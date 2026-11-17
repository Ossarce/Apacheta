{{-- Modo vista de la tarjeta del perfil. Lo usan profile/index y la respuesta JSON de
     ProfileController::update (al guardar sin recargar se reemplaza este bloque). --}}
@php
    $profile = $user->profile;
    $isOwner = Auth::id() === $user->id;
    $fullName = trim(($profile->first_name ?? '') . ' ' . ($profile->last_name ?? '')) ?: $user->username;
    $bio = $profile->bio ?: ($isOwner
        ? 'Aún no tienes bio. Cuéntanos tu historia de escalada desde Editar perfil.'
        : 'Aún no hay bio.');
    $websiteHost = $profile->website ? (parse_url($profile->website, PHP_URL_HOST) ?: $profile->website) : null;
@endphp

<img class="profile-avatar"
    src="{{ $profile->avatar
        ? Storage::disk('s3')->url('summithorns/summithorns/images/profiles/avatars/' . $profile->avatar)
        : asset('images/base/avatar-default.png') }}"
    alt="">{{-- decorativa: el nombre va en el h1 de al lado --}}

<div class="profile-info">
    <h1 class="profile-name">{{ $fullName }}</h1>
    <p class="profile-meta">
        <span>{{ '@' . $user->username }}</span>
        @if ($profile->location)
            <span class="profile-location">
                <span class="material-symbols-rounded" aria-hidden="true">location_on</span>
                {{ $profile->location }}
            </span>
        @endif
        {{-- Aportes a sectores, zonas y vías (activity_log): el mismo total público que la sección #aportes.
             profile/index lo pasa; la respuesta JSON de update no, y se cuenta aquí (solo los públicos). --}}
        @php $contributionTotal = $contributionsCount ?? App\Models\Activity::public()->where('user_id', $user->id)->count(); @endphp
        @if ($contributionTotal)
            <a class="profile-location profile-contributions-link" href="#aportes">
                <span class="material-symbols-rounded" aria-hidden="true">history</span>
                <span>{{ $contributionTotal }} {{ $contributionTotal === 1 ? 'aporte' : 'aportes' }} a sectores</span>
            </a>
        @endif
    </p>

    {{-- En una sola línea: .profile-bio usa white-space: pre-line para respetar los saltos de la bio --}}
    <p @class(['profile-bio', 'is-empty' => ! $profile->bio])>{{ $bio }}</p>

    @if ($profile->website || $profile->instagram || $profile->facebook)
        <div class="profile-links">
            @if ($profile->website)
                <a class="profile-link" href="{{ $profile->website }}" target="_blank" rel="noopener">
                    <span class="material-symbols-rounded" aria-hidden="true">link</span>
                    {{ $websiteHost }}
                </a>
            @endif
            @if ($profile->instagram)
                <a class="profile-link" href="{{ $profile->instagram }}" target="_blank" rel="noopener" aria-label="Instagram de {{ $user->username }}">
                    {{-- Logos de marca en SVG (Material Symbols no tiene logos) --}}
                    <svg class="profile-link-logo" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2.2c3.2 0 3.6 0 4.8.1 3.3.1 4.8 1.7 4.9 4.9.1 1.3.1 1.6.1 4.8s0 3.6-.1 4.8c-.1 3.2-1.7 4.8-4.9 4.9-1.3.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-3.3-.1-4.8-1.7-4.9-4.9C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8C2.4 3.9 3.9 2.4 7.2 2.3 8.4 2.2 8.8 2.2 12 2.2zM12 0C8.7 0 8.3 0 7.1.1 2.7.3.3 2.7.1 7.1 0 8.3 0 8.7 0 12s0 3.7.1 4.9c.2 4.4 2.6 6.8 7 7 1.2.1 1.6.1 4.9.1s3.7 0 4.9-.1c4.4-.2 6.8-2.6 7-7 .1-1.2.1-1.6.1-4.9s0-3.7-.1-4.9c-.2-4.4-2.6-6.8-7-7C15.7 0 15.3 0 12 0zm0 5.8a6.2 6.2 0 1 0 0 12.4 6.2 6.2 0 0 0 0-12.4zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.4-11.8a1.4 1.4 0 1 0 0 2.9 1.4 1.4 0 0 0 0-2.9z"/></svg>
                    Instagram
                </a>
            @endif
            @if ($profile->facebook)
                <a class="profile-link" href="{{ $profile->facebook }}" target="_blank" rel="noopener" aria-label="Facebook de {{ $user->username }}">
                    <svg class="profile-link-logo" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.69.24 2.69.24v2.97h-1.52c-1.49 0-1.95.93-1.95 1.89v2.26h3.33l-.53 3.49h-2.8V24C19.62 23.1 24 18.1 24 12.07z"/></svg>
                    Facebook
                </a>
            @endif
        </div>
    @endif

    @if ($isOwner)
        <div class="profile-actions">
            {{-- Con JS abre la edición en la tarjeta (initProfileEditor); sin JS, ?editar=1 hace lo mismo --}}
        <a class="button-outline" href="{{ route('profile.index', ['id' => $user->id, 'editar' => 1]) }}"
            data-profile-edit aria-controls="profile-edit-form" aria-expanded="false">Editar perfil</a>
            @if (Auth::user()->canModerate())
                <a class="button-outline" href="{{ route('moderation.reports') }}">Moderación</a>
            @endif
            @if (Auth::user()->isSuperuser())
                <a class="button-outline" href="{{ route('admin.panel') }}">Panel de administración</a>
            @endif
        </div>
    @endif
</div>
