<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Rules\MaxPixels;
use App\Models\Spot;
use App\Models\Topo;
use App\Models\Zone;
use App\Support\ImageUploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Fotos del topo de una zona (ADR-006). Se gestionan desde «Editar zona» (sección Fotos del topo): subir una foto
 * limpia, cambiar su descripción o reemplazarla, ordenarlas y eliminarlas. El editor (edit) es solo para las vías y
 * sus líneas, que se guardan en TopoLineController.
 */
class TopoController extends Controller
{
    public function create(Spot $spot, Zone $zone)
    {
        Gate::authorize('create', Topo::class);

        return view('community.topo-form', [
            'spot' => $spot,
            'zone' => $zone,
            'topo' => new Topo,
            'title' => "Agregar foto de topo · {$zone->name}",
        ]);
    }

    public function store(Request $request, Spot $spot, Zone $zone)
    {
        Gate::authorize('create', Topo::class);
        $data = $this->validated($request, creating: true);

        $topo = new Topo(ImageUploader::storeTopo($request->file('topo.image')));
        $topo->zone_id = $zone->id;
        $topo->caption = $data['caption'] ?? null;
        $topo->position = (int) $zone->topos()->max('position') + ($zone->topos()->exists() ? 1 : 0);
        $topo->save();

        toast('Foto agregada. Ahora dibuja las líneas.');

        return redirect()->route('topos.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id]);
    }

    // Editor de líneas
    public function edit(Request $request, Spot $spot, Zone $zone, Topo $topo)
    {
        Gate::authorize('update', $topo);

        $climbClass = $spot->climbClass();
        $climbs = $climbClass::where('zone_id', $zone->id)
            ->with('grade')
            ->orderByRaw('line IS NULL, line')
            ->orderBy('name')
            ->get();

        $climbIds = $climbs->pluck('id');
        $lines = $topo->lines()
            ->where('climbable_type', (new $climbClass)->getMorphClass())
            ->whereIn('climbable_id', $climbIds)
            ->get();
        $climbOfLine = $lines->pluck('climbable_id', 'id');

        $editorData = [
            'topo' => ['id' => $topo->id, 'width' => $topo->width, 'height' => $topo->height, 'image' => $topo->imageUrl()],
            'climbs' => $climbs->map(fn ($climb) => [
                'id' => $climb->id,
                'line' => $climb->line,
                'name' => $climb->name,
                'grade_id' => $climb->grade_id,
                'grade' => $climb->grade?->displayFor($request->user())['label'],
                'band' => $climb->grade?->band() ?? 'none',
            ])->values(),
            'lines' => $lines->map(fn ($line) => [
                'climb_id' => $line->climbable_id,
                'points' => $line->points,
                'markers' => ['start' => $line->startMarker(), 'end' => $line->endMarker()],
                'label' => $line->label,
                'branch_of' => $line->branch_of_id ? $climbOfLine->get($line->branch_of_id) : null,
            ])->values(),
            'version' => $topo->linesVersion(),
            'selected' => $request->integer('via') ?: null,
            // "Agregar vía" desde la zona: abre directo el formulario de vía nueva
            'openNew' => $request->boolean('nueva'),
            'urls' => [
                'sync' => route('topos.community.lines', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id]),
                'quickClimb' => route('climbs.community.quick', ['spot' => $spot->id, 'zone' => $zone->id]),
                // Datos de una vía existente: el JS reemplaza __ID__ por su id
                'updateClimb' => route('climbs.community.quick-update', ['spot' => $spot->id, 'zone' => $zone->id, 'climb' => '__ID__']),
                'zone' => route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]).'#topo-'.$topo->id,
            ],
            'noun' => $spot->isBoulder() ? ['singular' => 'boulder', 'plural' => 'boulders'] : ['singular' => 'vía', 'plural' => 'vías'],
        ];

        return view('community.topo-editor', [
            'spot' => $spot,
            'zone' => $zone,
            'topo' => $topo,
            'isBoulder' => $spot->isBoulder(),
            'zoneTopos' => $zone->topos()->get(['id', 'zone_id', 'caption', 'position']),
            'editorData' => $editorData,
            'title' => "Editar topo · {$zone->name}",
        ]);
    }

    // Descripción, orden y reemplazo de la foto (las líneas se conservan: están en coordenadas relativas)
    // Descripción y reemplazo de la foto, desde «Editar zona» (las líneas se conservan: están en coordenadas relativas)
    public function update(Request $request, Spot $spot, Zone $zone, Topo $topo)
    {
        Gate::authorize('update', $topo);
        $data = $this->validated($request, creating: false);

        $topo->caption = $data['caption'] ?? null;
        if ($request->hasFile('topo.image')) {
            $topo->fill(ImageUploader::storeTopo($request->file('topo.image')));
        }
        $topo->save();

        toast('Foto del topo actualizada.');

        return $this->backToPhotos($spot, $zone);
    }

    // Subir o bajar la foto en el orden de la zona: intercambia la posición con su vecina (cada cambio, auditado)
    public function move(Request $request, Spot $spot, Zone $zone, Topo $topo)
    {
        Gate::authorize('update', $topo);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($zone, $topo, $direction) {
            // Posiciones correlativas primero (0, 1, 2…): así no hay empates que hagan saltar el intercambio
            $ordered = $zone->topos()->get()->values();
            foreach ($ordered as $index => $item) {
                if ($item->position !== $index) {
                    $item->update(['position' => $index]);
                }
            }

            $index = $ordered->search(fn ($item) => $item->id === $topo->id);
            $neighbor = $ordered->get($direction === 'up' ? $index - 1 : $index + 1);
            if (! $neighbor) {
                return;
            }

            $current = $ordered[$index];
            [$a, $b] = [$current->position, $neighbor->position];
            $current->update(['position' => $b]);
            $neighbor->update(['position' => $a]);
        });

        return $this->backToPhotos($spot, $zone);
    }

    public function destroy(Spot $spot, Zone $zone, Topo $topo)
    {
        Gate::authorize('delete', $topo);
        $topo->delete();

        toast('Foto del topo eliminada. Queda en el historial y moderación la puede restaurar.');

        return $this->backToPhotos($spot, $zone);
    }

    // Las fotos se gestionan en «Editar zona» (sección Fotos del topo)
    private function backToPhotos(Spot $spot, Zone $zone)
    {
        return redirect()->to(route('zones.community.edit', ['spot' => $spot->id, 'zone' => $zone->id]).'#fotos');
    }

    /**
     * Reglas de una foto de topo (también al crear una zona: su foto es la primera del topo). Sin recorte: se pide
     * un mínimo de ancho para que las líneas se puedan trazar con detalle.
     */
    public static function imageRules(bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240', 'dimensions:min_width=1000', new MaxPixels];
    }

    public static function imageMessages(string $field): array
    {
        return [
            "{$field}.dimensions" => 'La foto debe tener al menos 1000 px de ancho para trazar las líneas con detalle.',
            "{$field}.max" => 'La foto no puede pesar más de 10 MB.',
        ];
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'topo.image' => self::imageRules($creating),
            'topo.caption' => ['nullable', 'string', 'max:120'],
        ], self::imageMessages('topo.image'))['topo'] ?? [];
    }
}
