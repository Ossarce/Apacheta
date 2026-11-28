<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Rules\MaxPixels;
use App\Rules\UniqueIgnoringCase;
use App\Models\ClimbingType;
use App\Models\Spot;
use App\Support\ImageUploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Edición comunitaria de sectores (usuarios con correo verificado). Cada cambio lo registra
 * el trait Auditable del modelo; eliminar (papelera) es solo para admins.
 */
class SpotEditController extends Controller
{
    public function create()
    {
        Gate::authorize('create', Spot::class);

        return view('community.spot-form', [
            'spot' => new Spot(['bus' => 0, 'car' => 0, 'bike' => 0]),
            'climbingTypes' => ClimbingType::optionsFor(),
            'title' => 'Agregar sector',
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Spot::class);
        $data = $this->validated($request);

        $spot = new Spot();
        $spot->user_id = Auth::id();
        $this->fill($spot, $data, $request);
        $spot->image = ImageUploader::storeCover($request->file('spot.image'), ImageUploader::SPOTS);
        $spot->save();

        toast('¡Sector agregado! Gracias por aportar.');

        return redirect()->route('public.spot', $spot->id);
    }

    public function edit(Spot $spot)
    {
        Gate::authorize('update', $spot);

        return view('community.spot-form', [
            'spot' => $spot,
            'climbingTypes' => ClimbingType::optionsFor($spot->climbing_type_id),
            'title' => "Editar {$spot->name}",
        ]);
    }

    public function update(Request $request, Spot $spot)
    {
        Gate::authorize('update', $spot);
        $data = $this->validated($request, $spot);

        $this->fill($spot, $data, $request);
        if ($request->hasFile('spot.image')) {
            $spot->image = ImageUploader::storeCover($request->file('spot.image'), ImageUploader::SPOTS);
        }
        $spot->save();

        toast('Sector actualizado.');

        return redirect()->route('public.spot', $spot->id);
    }

    // Papelera (soft delete): moderadores; se restaura desde /moderacion/papelera
    public function destroy(Spot $spot)
    {
        Gate::authorize('delete', $spot);
        $spot->delete();

        toast('Sector enviado a la papelera. Puedes restaurarlo desde la papelera de moderación.');

        return redirect()->route('public.spots');
    }

    private function validated(Request $request, ?Spot $spot = null): array
    {
        return $request->validate([
            'spot.name' => ['required', 'string', 'max:120', (new UniqueIgnoringCase('spots'))->ignore($spot?->id)],
            // Tipos retirados no se asignan, salvo que el sector ya lo tenga
            'spot.climbing_type_id' => ['required', 'integer', Rule::exists('climbing_types', 'id')
                ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $spot?->climbing_type_id))],
            'spot.image' => [$spot ? 'nullable' : 'required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120', new MaxPixels],
            'spot.description' => ['required', 'string', 'min:30'],
            'spot.region' => ['required', 'string', 'max:120'],
            'spot.latitude' => ['required', 'numeric', 'between:-90,90'],
            'spot.longitude' => ['required', 'numeric', 'between:-180,180'],
        ])['spot'];
    }

    private function fill(Spot $spot, array $data, Request $request): void
    {
        $spot->name = $data['name'];
        $spot->climbing_type_id = $data['climbing_type_id'];
        $spot->description = $data['description'];
        $spot->region = $data['region'];
        $spot->latitude = $data['latitude'];
        $spot->longitude = $data['longitude'];
        $spot->bus = $request->boolean('spot.bus');
        $spot->car = $request->boolean('spot.car');
        $spot->bike = $request->boolean('spot.bike');
    }
}
