<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Spot;
use App\Models\Topo;
use App\Models\Zone;
use App\Support\ImageUploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;

/**
 * Edición comunitaria de zonas de un sector. Rutas con scopeBindings: la zona pertenece al sector.
 * Las fotos de una zona son las de su topo: al crearla, su foto es la primera del topo; después se gestionan en la
 * sección «Fotos del topo» de esta misma página (TopoController). zones.image solo queda en zonas antiguas.
 */
class ZoneEditController extends Controller
{
    public function create(Spot $spot)
    {
        Gate::authorize('create', Zone::class);

        return view('community.zone-form', [
            'spot' => $spot,
            'zone' => new Zone,
            'title' => "Agregar zona · {$spot->name}",
        ]);
    }

    // La foto de una zona nueva es la primera foto de su topo (sin recorte): se sube una vez y se pasa a dibujar
    public function store(Request $request, Spot $spot)
    {
        Gate::authorize('create', Zone::class);
        Gate::authorize('create', Topo::class);
        $data = $this->validated($request, creating: true);

        // La foto se procesa y se sube a R2 antes de abrir la transacción: así la base no queda con una transacción
        // abierta mientras se esperan tres subidas. Si después falla el guardado, se borran los archivos subidos.
        $photo = ImageUploader::storeTopo($request->file('zone.image'));

        try {
            $zone = DB::transaction(function () use ($spot, $data, $photo) {
                $zone = new Zone;
                $zone->spot_id = $spot->id;
                $zone->name = $data['name'];
                $zone->details = $data['details'] ?? null;
                $zone->save();

                $topo = new Topo($photo);
                $topo->zone_id = $zone->id;
                $topo->position = 0;
                $topo->save();

                return $zone->setRelation('coverTopo', $topo);
            });
        } catch (\Throwable $e) {
            Storage::disk('s3')->delete(array_map(
                fn ($name) => ImageUploader::TOPOS.$name,
                array_filter([$photo['image'], $photo['image_sm'], $photo['image_thumb']])
            ));

            throw $e;
        }

        toast('Zona creada. Ahora agrega sus vías y dibuja sus líneas.');

        return redirect()->route('topos.community.edit', [
            'spot' => $spot->id, 'zone' => $zone->id, 'topo' => $zone->coverTopo->id, 'nueva' => 1,
        ]);
    }

    // Datos de la zona + Fotos del topo (las fotos se gestionan aquí; el editor es solo para las líneas)
    public function edit(Spot $spot, Zone $zone)
    {
        Gate::authorize('update', $zone);

        return view('community.zone-form', [
            'spot' => $spot,
            'zone' => $zone,
            'topos' => $zone->topos()->withCount('lines')->get(),
            'title' => "Editar {$zone->name} · {$spot->name}",
        ]);
    }

    // Solo nombre y detalles: las fotos tienen su propia sección (TopoController)
    public function update(Request $request, Spot $spot, Zone $zone)
    {
        Gate::authorize('update', $zone);
        $data = $this->validated($request, creating: false);

        $zone->name = $data['name'];
        $zone->details = $data['details'] ?? null;
        $zone->save();

        toast('Zona actualizada.');

        return redirect()->route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]);
    }

    public function destroy(Spot $spot, Zone $zone)
    {
        Gate::authorize('delete', $zone);
        $zone->delete();

        toast('Zona enviada a la papelera. Puedes restaurarla desde la papelera de moderación.');

        return redirect()->route('public.spot', $spot->id);
    }

    private function validated(Request $request, bool $creating): array
    {
        return $request->validate(array_filter([
            'zone.name' => ['required', 'string', 'max:120'],
            // Al crear: la foto de la pared, que será la primera foto del topo
            'zone.image' => $creating ? TopoController::imageRules(true) : null,
            'zone.details' => ['nullable', 'string'],
        ]), TopoController::imageMessages('zone.image'))['zone'];
    }
}
