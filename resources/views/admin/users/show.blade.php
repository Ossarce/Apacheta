{{-- Detalle de un usuario (Admin\UserController@show): datos, aportes y cambio de rol (con confirmación).
     Las reglas del cambio están en User::roleChangeBlocker (propio rol, último superusuario). --}}
@extends('layouts.panel', ['title' => $user->username])

@section('panel')
@php
    $profile = $user->profile;
    $fullName = trim(($profile->first_name ?? '') . ' ' . ($profile->last_name ?? ''));
    $isSelf = auth()->user()->is($user);
    // Bloqueo que no depende del rol elegido: el propio, o el único superusuario (no puede bajar a ningún otro)
    $blocker = $user->roleChangeBlocker(App\Models\User::ROLE_USER, auth()->user());
@endphp

<p class="panel-back">
    <a href="{{ route('admin.users.index') }}">
        <span class="material-symbols-rounded" aria-hidden="true">chevron_left</span>
        Usuarios
    </a>
</p>

<section class="panel-card panel-user" aria-labelledby="user-title">
    <img class="panel-user-avatar" alt=""
        src="{{ $profile?->avatar
            ? Storage::disk('s3')->url('summithorns/summithorns/images/profiles/avatars/' . $profile->avatar)
            : asset('images/base/avatar-default.png') }}">
    <div class="panel-user-body">
        <h1 class="panel-title" id="user-title">{{ $user->username }}</h1>
        @if ($fullName !== '')
            <p class="panel-lead">{{ $fullName }}</p>
        @endif
        <dl class="panel-facts">
            <div>
                <dt>Correo</dt>
                <dd>{{ $user->email }} · {{ $user->email_verified_at ? 'verificado' : 'sin verificar' }}</dd>
            </div>
            <div>
                <dt>Rol</dt>
                <dd>{{ $user->roleLabel() }}</dd>
            </div>
            <div>
                <dt>Registro</dt>
                <dd><time datetime="{{ $user->created_at?->toIso8601String() }}">{{ $user->created_at?->locale('es')->translatedFormat('j \d\e F, Y') }}</time></dd>
            </div>
            @if ($profile?->location)
                <div>
                    <dt>Ubicación</dt>
                    <dd>{{ $profile->location }}</dd>
                </div>
            @endif
        </dl>
        <div class="panel-actions">
            <a class="button-outline button-small" href="{{ route('profile.index', $user->id) }}">
                <span class="material-symbols-rounded" aria-hidden="true">person</span>
                Perfil público
            </a>
            <a class="button-outline button-small" href="{{ route('profile.contributions', $user->id) }}">
                <span class="material-symbols-rounded" aria-hidden="true">history</span>
                Historial de aportes
            </a>
        </div>
    </div>
</section>

<ul class="panel-stats panel-stats--compact">
    <li class="panel-stat">
        <span class="material-symbols-rounded panel-stat-icon" aria-hidden="true">landscape</span>
        <p class="panel-stat-value">{{ $user->spots_count }} <span>{{ $user->spots_count === 1 ? 'sector creado' : 'sectores creados' }}</span></p>
    </li>
    <li class="panel-stat">
        <span class="material-symbols-rounded panel-stat-icon" aria-hidden="true">article</span>
        <p class="panel-stat-value">{{ $user->entries_count }} <span>{{ $user->entries_count === 1 ? 'entrada del blog' : 'entradas del blog' }}</span></p>
    </li>
    <li class="panel-stat">
        <span class="material-symbols-rounded panel-stat-icon" aria-hidden="true">forum</span>
        <p class="panel-stat-value">{{ $user->comments_count }} <span>{{ $user->comments_count === 1 ? 'comentario' : 'comentarios' }}</span></p>
        @if ($user->comments_count)
            <a class="panel-stat-link" href="{{ route('admin.comments.index', ['q' => $user->username]) }}">Ver sus comentarios</a>
        @endif
    </li>
</ul>

<section class="panel-card" aria-labelledby="role-title">
    <h2 class="panel-card-title" id="role-title">Rol</h2>
    {{-- Lo que permite el rol actual (permisos de la tabla permission_role; el superusuario lo tiene todo) --}}
    <p class="panel-card-text">
        <strong>{{ $user->roleLabel() }}:</strong>
        @if ($user->isSuperuser())
            tiene todos los permisos.
        @elseif ($user->role && $user->role->permissionKeys())
            {{ collect($user->role->permissionKeys())->map(fn ($key) => App\Support\Permissions::label($key))->join('; ') }}.
        @else
            sin permisos especiales (comenta, reporta y aporta a la comunidad).
        @endif
        Los permisos de cada rol se definen en
        @if (auth()->user()->hasPermission('roles.gestionar'))
            <a href="{{ route('admin.roles.index') }}">Roles</a>.
        @else
            Roles.
        @endif
    </p>

    @if ($blocker)
        <p class="panel-note">
            <span class="material-symbols-rounded" aria-hidden="true">info</span>
            {{ $blocker }}
        </p>
    @endif

    @unless ($isSelf)
        <form class="panel-role-form" method="POST" action="{{ route('admin.users.role', $user) }}"
            data-confirm data-confirm-title="¿Cambiar el rol de {{ $user->username }}?"
            data-confirm-text="El cambio se aplica de inmediato: cambia lo que puede hacer en el sitio."
            data-confirm-action="Cambiar rol" data-confirm-icon="admin_panel_settings" data-confirm-tone="primary">
            @csrf
            @method('PATCH')
            <x-field name="role" label="Nuevo rol" as="select" :disabled="(bool) $blocker">
                @foreach ($roles as $option)
                    {{-- Solo los que quien edita puede dar (Role::grantBlockerFor), y el actual para que se vea --}}
                    @if ((int) $option->id === (int) $user->role_id || ! $option->grantBlockerFor(auth()->user()))
                        <option value="{{ $option->id }}" @selected((int) old('role', $user->role_id) === $option->id)>{{ $option->label() }}</option>
                    @endif
                @endforeach
            </x-field>
            <button type="submit" class="button-primary" @disabled($blocker)>Guardar rol</button>
        </form>
    @endunless
</section>
@endsection
