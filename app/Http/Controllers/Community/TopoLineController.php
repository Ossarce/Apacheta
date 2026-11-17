<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Spot;
use App\Models\Topo;
use App\Models\TopoLine;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Guarda de una vez todas las líneas de un topo (editor). Compara con lo guardado y crea, edita solo las que
 * cambiaron y envía a la papelera las que se quitaron: cada línea tiene su propio registro en el historial, así
 * que se revierte por separado. Las líneas se identifican por su vía (una por vía en cada foto); una variante
 * referencia a la vía de la línea de la que nace (branch_of = id de la vía).
 */
class TopoLineController extends Controller
{
    public function sync(Request $request, Spot $spot, Zone $zone, Topo $topo)
    {
        Gate::authorize('update', $topo);

        $data = $request->validate([
            'version' => ['required', 'string'],
            'lines' => ['present', 'array', 'max:200'],
            'lines.*.climb_id' => ['required', 'integer', 'distinct'],
            'lines.*.points' => ['required', 'array', 'min:2', 'max:300'],
            'lines.*.points.*' => ['required', 'array', 'min:2', 'max:3'],
            'lines.*.points.*.0' => ['required', 'numeric', 'between:0,1'],
            'lines.*.points.*.1' => ['required', 'numeric', 'between:0,1'],
            'lines.*.points.*.2' => ['sometimes', 'boolean'],
            'lines.*.markers' => ['nullable', 'array'],
            'lines.*.markers.start' => ['nullable', Rule::in(TopoLine::START_MARKERS)],
            'lines.*.markers.end' => ['nullable', Rule::in(TopoLine::END_MARKERS)],
            'lines.*.label' => ['nullable', 'array', 'size:2'],
            'lines.*.label.*' => ['numeric', 'between:0,1'],
            'lines.*.branch_of' => ['nullable', 'integer'],
        ], [
            'lines.*.points.min' => 'Cada línea necesita al menos dos puntos.',
            'lines.*.points.*.*.between' => 'Hay puntos fuera de la foto.',
        ]);

        $climbClass = $spot->climbClass();
        $morph = (new $climbClass)->getMorphClass();
        $incoming = collect($data['lines'])->keyBy('climb_id');

        // Solo vías/boulders de esta zona (y del tipo del sector) que no estén en la papelera
        $activeIds = $climbClass::where('zone_id', $zone->id)->pluck('id');
        if ($incoming->keys()->diff($activeIds)->isNotEmpty()) {
            throw ValidationException::withMessages(['lines' => 'Hay líneas de vías que no son de esta zona.']);
        }
        $order = $this->parentsFirst($incoming);

        return DB::transaction(function () use ($topo, $morph, $incoming, $order, $activeIds, $data) {
            // Bloquea el topo: dos guardados a la vez se ordenan y el segundo ve la versión nueva
            Topo::whereKey($topo->id)->lockForUpdate()->first();
            if (! hash_equals($topo->linesVersion(), $data['version'])) {
                return response()->json([
                    'message' => 'Alguien guardó cambios en este topo mientras lo editabas. Recarga la página para ver la versión actual (perderás lo que no guardaste).',
                ], 409);
            }

            $existing = $topo->lines()->withTrashed()->where('climbable_type', $morph)->get()->keyBy('climbable_id');
            $saved = collect();

            foreach ($order as $climbId) {
                $payload = $incoming[$climbId];
                $line = $existing->get($climbId) ?? new TopoLine([
                    'topo_id' => $topo->id,
                    'climbable_type' => $morph,
                    'climbable_id' => $climbId,
                ]);
                Gate::authorize($line->exists ? 'update' : 'create', $line->exists ? $line : TopoLine::class);

                if ($line->trashed()) {
                    $line->restore();
                }

                $line->points = $this->normalizePoints($payload['points']);
                $line->markers = $this->normalizeMarkers($payload['markers'] ?? null);
                $line->label = isset($payload['label']) ? array_map(fn ($v) => round((float) $v, 4), array_values($payload['label'])) : null;
                $line->branch_of_id = isset($payload['branch_of']) ? $saved[$payload['branch_of']]->id : null;
                $line->save(); // sin cambios no hace nada (ni registra en el historial)

                $saved[$climbId] = $line;
            }

            // Se quitaron del editor: a la papelera. Las de vías que están en la papelera no se tocan (el editor no
            // las muestra); así, al restaurar la vía, su línea vuelve.
            $existing
                ->reject(fn ($line) => $line->trashed() || $incoming->has($line->climbable_id))
                ->filter(fn ($line) => $activeIds->contains($line->climbable_id))
                ->each(function ($line) {
                    Gate::authorize('delete', $line);
                    $line->delete();
                });

            return response()->json([
                'version' => $topo->linesVersion(),
                'saved' => $saved->count(),
            ]);
        });
    }

    /**
     * Orden de guardado: cada variante después de la línea de la que nace (necesita su id). Valida que la línea
     * madre exista en el topo y que no haya ciclos (A nace de B y B de A).
     *
     * @return array<int, int> ids de vía
     */
    private function parentsFirst($incoming): array
    {
        $order = [];
        $state = []; // 1 = visitando, 2 = listo

        $visit = function (int $climbId) use (&$visit, &$order, &$state, $incoming) {
            if (($state[$climbId] ?? 0) === 2) {
                return;
            }
            if (($state[$climbId] ?? 0) === 1) {
                throw ValidationException::withMessages(['lines' => 'Las variantes no pueden nacer unas de otras en círculo.']);
            }
            $state[$climbId] = 1;

            $parent = $incoming[$climbId]['branch_of'] ?? null;
            if ($parent !== null) {
                if ((int) $parent === $climbId || ! $incoming->has($parent)) {
                    throw ValidationException::withMessages(['lines' => 'Una variante debe nacer de otra línea de esta foto.']);
                }
                $visit((int) $parent);
            }

            $state[$climbId] = 2;
            $order[] = $climbId;
        };

        foreach ($incoming->keys() as $climbId) {
            $visit((int) $climbId);
        }

        return $order;
    }

    // 4 decimales (0,1 px en una foto de 2400 px) y la marca de tramo oculto solo cuando está
    private function normalizePoints(array $points): array
    {
        return array_map(function ($point) {
            $normalized = [round((float) $point[0], 4), round((float) $point[1], 4)];
            if (! empty($point[2])) {
                $normalized[] = 1;
            }

            return $normalized;
        }, array_values($points));
    }

    private function normalizeMarkers(?array $markers): ?array
    {
        $markers = ['start' => $markers['start'] ?? null, 'end' => $markers['end'] ?? null];

        return array_filter($markers) ? $markers : null;
    }
}
