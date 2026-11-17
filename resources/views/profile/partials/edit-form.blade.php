{{-- Modo edición de la tarjeta del perfil (solo el dueño). Con JS se guarda por fetch sin recargar
     (initProfileEditor en app.js); sin JS es un envío normal que vuelve al perfil. --}}
@php
    $profile = $user->profile;
    $avatarUrl = $profile->avatar
        ? Storage::disk('s3')->url('summithorns/summithorns/images/profiles/avatars/' . $profile->avatar)
        : asset('images/base/avatar-default.png');
    $avatarError = $errors->first('profile.avatar');
    $bioLength = mb_strlen(old('profile.bio', $profile->bio ?? ''));
@endphp

<form id="profile-edit-form" class="profile-edit" data-profile-form method="POST"
    action="{{ route('profile.update', $user->id) }}" enctype="multipart/form-data" novalidate
    aria-labelledby="profile-edit-title" @unless ($editing) hidden @endunless>
    @csrf
    @method('PUT')

    <h2 class="profile-edit-title" id="profile-edit-title">Editar perfil</h2>

    <x-form-alert type="error" data-profile-form-error hidden>No pudimos guardar los cambios. Inténtalo de nuevo.</x-form-alert>

    <div class="profile-edit-avatar field">
        <img class="profile-avatar" src="{{ $avatarUrl }}" alt="" data-avatar-preview data-original-src="{{ $avatarUrl }}">
        <input type="file" id="profile-avatar" name="profile[avatar]" class="sr-only" accept="image/png,image/jpeg,image/webp"
            aria-describedby="profile-avatar-hint{{ $avatarError ? ' profile-avatar-error' : '' }}" data-avatar-input>
        <label for="profile-avatar" class="button-outline profile-avatar-button">
            <span class="material-symbols-rounded" aria-hidden="true">photo_camera</span>
            Cambiar foto
        </label>
        <p class="field-hint" id="profile-avatar-hint">PNG, JPG o WEBP. Al elegirla, decides qué parte se ve en el círculo.</p>
        @if ($avatarError)
            <p class="field-error" id="profile-avatar-error">
                <span class="material-symbols-rounded" aria-hidden="true">error</span>
                {{ $avatarError }}
            </p>
        @endif
    </div>

    <div class="profile-edit-fields">
        <div class="profile-edit-row">
            <x-field name="profile.first_name" label="Nombre" :value="$profile->first_name" required autocomplete="given-name" />
            <x-field name="profile.last_name" label="Apellido" :value="$profile->last_name" autocomplete="family-name" />
        </div>

        <x-field name="profile.location" label="Ubicación" :value="$profile->location" placeholder="Ej.: Santiago, Chile" autocomplete="address-level2" />

        <div class="profile-edit-bio">
            <x-field name="profile.bio" label="Bio" as="textarea" :value="$profile->bio" rows="4" maxlength="300"
                placeholder="Cuéntanos tu historia de escalada" aria-describedby="profile-bio-count" data-char-source />
            <p class="field-hint profile-bio-count" id="profile-bio-count" data-char-count>{{ $bioLength }}/300</p>
        </div>

        <x-field name="profile.website" label="Sitio web" type="url" :value="$profile->website" placeholder="https://tusitio.cl" autocomplete="url" />
        <div class="profile-edit-row">
            <x-field name="profile.instagram" label="Instagram" type="url" :value="$profile->instagram" placeholder="https://instagram.com/usuario" />
            <x-field name="profile.facebook" label="Facebook" type="url" :value="$profile->facebook" placeholder="https://facebook.com/usuario" />
        </div>

        {{-- Sistema en el que ver los grados (se convierten por equivalencia; "Como se cargó" muestra el original) --}}
        <fieldset class="profile-edit-grades">
            <legend>Cómo ver los grados</legend>
            <p class="field-hint">Los grados se muestran convertidos (≈) al sistema que elijas; el original queda a la vista al pasar el cursor.</p>
            <div class="profile-edit-row">
                @foreach (['route' => ['grades.route_system_id', 'Vías', $user->route_grade_system_id], 'boulder' => ['grades.boulder_system_id', 'Boulders', $user->boulder_grade_system_id]] as $discipline => [$name, $label, $current])
                    <x-field :name="$name" :label="$label" as="select">
                        <option value="">Como se cargó</option>
                        @foreach (App\Models\GradeSystem::forDiscipline($discipline)->orderBy('name')->get() as $system)
                            <option value="{{ $system->id }}" @selected((int) old($name, $current) === $system->id)>{{ $system->name }}</option>
                        @endforeach
                    </x-field>
                @endforeach
            </div>
        </fieldset>

        <div class="profile-edit-actions">
            <a class="button-outline" href="{{ route('profile.index', $user->id) }}" data-profile-cancel>Cancelar</a>
            <button type="submit" class="button-primary" data-profile-submit>Guardar cambios</button>
        </div>
    </div>
</form>

{{-- Fuera del formulario del perfil: el diálogo tiene su propio <form method="dialog"> (no se anidan) --}}
@include('profile.partials.avatar-crop-dialog')
