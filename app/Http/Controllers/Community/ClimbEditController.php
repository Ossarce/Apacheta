<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Spot;
use App\Models\Topo;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Edición comunitaria de vías y boulders de una zona. El tipo depende del sector:
 * sector "Boulder" → boulders; cualquier otro (Deportiva, Mixta, Tradicional) → vías.
 */
class ClimbEditController extends Controller
{
    public function create(Spot $spot, Zone $zone)
    {
        $class = $this->climbClass($spot);
        Gate::authorize('create', $class);

        // Con topo, una vía se agrega dibujándola: un solo lugar (el editor, con el formulario de vía nueva abierto)
        if ($topo = $zone->coverTopo) {
            return redirect()->route('topos.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id, 'nueva' => 1]);
        }

        return view('community.climb-form', $this->formData($spot, $zone, new $class));
    }

    public function store(Request $request, Spot $spot, Zone $zone)
    {
        $class = $this->climbClass($spot);
        Gate::authorize('create', $class);

        $climb = new $class;
        $climb->zone_id = $zone->id;
        $this->fill($climb, $this->validated($request, $spot, $climb));
        $climb->save();

        toast($this->isBoulder($spot) ? '¡Boulder agregado!' : '¡Vía agregada!');

        return redirect()->route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]);
    }

    // Alta rápida desde el editor del topo (JSON): misma validación que el formulario
    public function quickStore(Request $request, Spot $spot, Zone $zone)
    {
        $class = $this->climbClass($spot);
        Gate::authorize('create', $class);

        $climb = new $class;
        $climb->zone_id = $zone->id;
        $this->fill($climb, $this->validated($request, $spot, $climb));
        $climb->save();
        $climb->load('grade');

        return response()->json($this->climbJson($climb, $request), 201);
    }

    public function edit(Spot $spot, Zone $zone, int $climb)
    {
        $model = $this->findClimb($spot, $zone, $climb);
        Gate::authorize('update', $model);

        // Con topo, la vía se edita en el editor (datos y línea juntos)
        if ($topo = $this->topoFor($zone, $model)) {
            return redirect()->route('topos.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topo->id, 'via' => $model->id]);
        }

        return view('community.climb-form', $this->formData($spot, $zone, $model));
    }

    public function update(Request $request, Spot $spot, Zone $zone, int $climb)
    {
        $model = $this->findClimb($spot, $zone, $climb);
        Gate::authorize('update', $model);

        $this->fill($model, $this->validated($request, $spot, $model));
        $model->save();

        toast($this->isBoulder($spot) ? 'Boulder actualizado.' : 'Vía actualizada.');

        return redirect()->route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]);
    }

    // Datos de una vía existente desde el editor del topo (JSON): misma validación que el formulario
    public function quickUpdate(Request $request, Spot $spot, Zone $zone, int $climb)
    {
        $model = $this->findClimb($spot, $zone, $climb);
        Gate::authorize('update', $model);

        $this->fill($model, $this->validated($request, $spot, $model));
        $model->save();

        return response()->json($this->climbJson($model->load('grade'), $request));
    }

    /**
     * Foto del topo donde se edita una vía: la que tiene su línea o, si no la tiene dibujada, la primera.
     * null = la zona no tiene topo (se usa el formulario).
     */
    public static function topoFor(Zone $zone, Model $climb): ?Topo
    {
        return $zone->topos()
            ->whereHas('lines', fn ($q) => $q->where('climbable_type', $climb->getMorphClass())->where('climbable_id', $climb->id))
            ->first() ?? $zone->coverTopo;
    }

    private function climbJson(Model $climb, Request $request): array
    {
        return [
            'id' => $climb->id,
            'line' => $climb->line,
            'name' => $climb->name,
            'grade_id' => $climb->grade_id,
            'grade' => $climb->grade?->displayFor($request->user())['label'],
            'band' => $climb->grade?->band() ?? 'none',
        ];
    }

    public function destroy(Spot $spot, Zone $zone, int $climb)
    {
        $model = $this->findClimb($spot, $zone, $climb);
        Gate::authorize('delete', $model);
        $model->delete();

        toast(($this->isBoulder($spot) ? 'Boulder enviado' : 'Vía enviada').' a la papelera.');

        return redirect()->route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]);
    }

    private function isBoulder(Spot $spot): bool
    {
        return $spot->isBoulder();
    }

    private function climbClass(Spot $spot): string
    {
        return $spot->climbClass();
    }

    // La vía/boulder debe ser de esta zona (que ya es de este sector por scopeBindings)
    private function findClimb(Spot $spot, Zone $zone, int $id): Model
    {
        return $this->climbClass($spot)::where('zone_id', $zone->id)->findOrFail($id);
    }

    private function formData(Spot $spot, Zone $zone, Model $climb): array
    {
        $isBoulder = $this->isBoulder($spot);
        $noun = $isBoulder ? 'boulder' : 'vía';

        return [
            'spot' => $spot,
            'zone' => $zone,
            'climb' => $climb,
            'isBoulder' => $isBoulder,
            'discipline' => $isBoulder ? 'boulder' : 'route',
            'title' => ($climb->exists ? "Editar {$climb->name}" : "Agregar {$noun}")." · {$zone->name}",
        ];
    }

    private function validated(Request $request, Spot $spot, Model $climb): array
    {
        return $request->validate([
            'climb.line' => ['nullable', 'integer', 'min:1', 'max:999'],
            'climb.name' => ['required', 'string', 'max:120'],
            // Sin grado = proyecto; un grado retirado solo se acepta si ya era el suyo
            'climb.grade_id' => Grade::rules($this->isBoulder($spot) ? 'boulder' : 'route', $climb->grade_id),
        ])['climb'];
    }

    private function fill(Model $climb, array $data): void
    {
        $climb->line = $data['line'] ?? null;
        $climb->name = $data['name'];
        $climb->grade_id = $data['grade_id'] ?? null;
    }
}
