<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Rules\MaxPixels;
use App\Models\Profile;
use App\Models\User;
use App\Support\ImageUploader;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{

    public function index(string $id) {
        $user = User::with('profile', 'favorites.spot')->findOrFail($id);

        // Entradas del usuario: mismas cards que el blog; al paginar baja a la sección
        $entries = $user->entries()->with(['user', 'tags'])->latest()
            ->paginate(6)->fragment('entradas');

        $title = $user->username;

        // Aportes a sectores, zonas y vías (edición comunitaria): los 5 más recientes + el total
        $contributions = Activity::public()->where('user_id', $user->id)->with(['user.profile', 'subject', 'spot'])->latest('id')->take(5)->get();
        Activity::preloadSubjectUrls($contributions);
        $contributionsCount = Activity::public()->where('user_id', $user->id)->count();

        return view('profile.index', compact('user', 'entries', 'title', 'contributions', 'contributionsCount'));
    }

    /**
     * La edición se hace en el mismo perfil: esta ruta abre la tarjeta en modo edición.
     */
    public function edit(string $id) {
        $user = User::findOrFail($id);

        if(Auth::id() !== $user->id) {
            toast('No tienes permisos para ver esta página.', 'error');

            return redirect()->route('public.home');
        }

        return redirect()->route('profile.index', ['id' => $user->id, 'editar' => 1]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request, string $id)
    {
        $user = User::with('profile')->findOrFail($id);

        // Solo el dueño puede editar su perfil
        abort_unless(Auth::id() === $user->id, 403);

        $request->validate([
            'profile.first_name' => 'required|string|max:200',
            'profile.last_name' => 'nullable|string|max:200',
            'profile.avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', new MaxPixels],
            'profile.location' => 'nullable|string|max:255',
            'profile.bio' => 'nullable|string|max:300', // columna de 300 (2026_11_17_000000_widen_profiles_bio)
            'profile.website' => 'nullable|url|max:200',
            'profile.instagram' => 'nullable|url|max:300',
            'profile.facebook' => 'nullable|url|max:300',
            'grades.route_system_id' => ['nullable', 'integer', $this->gradeSystemRule('route')],
            'grades.boulder_system_id' => ['nullable', 'integer', $this->gradeSystemRule('boulder')],
        ]);

        $profile = $user->profile;

        // Avatar cuadrado (se muestra en círculo) y siempre WebP, con el mismo nombre aleatorio que las demás imágenes
        if($request->hasFile('profile.avatar')) {
            if($profile->avatar) {
                Storage::disk('s3')->delete(ImageUploader::AVATARS . $profile->avatar);
            }

            $profile->avatar = ImageUploader::store($request->file('profile.avatar'), ImageUploader::AVATARS, 400, 400);
        }

        $profile->first_name = $request->input('profile.first_name');
        $profile->last_name = $request->input('profile.last_name');
        $profile->location = $request->input('profile.location');
        $profile->bio = $request->input('profile.bio');
        $profile->website = $request->input('profile.website');
        $profile->instagram = $request->input('profile.instagram');
        $profile->facebook = $request->input('profile.facebook');

        $profile->save();

        // Sistema preferido para ver los grados (null: como se cargaron)
        $user->route_grade_system_id = $request->input('grades.route_system_id') ?: null;
        $user->boulder_grade_system_id = $request->input('grades.boulder_system_id') ?: null;
        $user->save();

        // Edición en la misma vista (fetch): devuelve la tarjeta ya actualizada
        if($request->expectsJson()) {
            return response()->json([
                'message' => 'Perfil actualizado.',
                'html' => view('profile.partials.card-view', ['user' => $user->fresh('profile')])->render(),
            ]);
        }

        toast('Perfil actualizado.');
        return redirect()->route('profile.index', $user->id);
    }

    // Sistema de graduación activo de la disciplina
    private function gradeSystemRule(string $discipline)
    {
        return Rule::exists('grade_systems', 'id')->where('discipline', $discipline)->whereNull('deleted_at');
    }
}
