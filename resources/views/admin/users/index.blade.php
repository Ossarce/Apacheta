{{-- Usuarios (Admin\UserController@index): búsqueda por nombre/correo, filtro por rol y una fila por usuario.
     La tabla pasa a tarjetas apiladas en móvil (data-label en cada celda). --}}
@extends('layouts.panel', ['title' => 'Usuarios'])

@section('panel')
@php
    $filters = ['' => 'Todos'] + $roles->mapWithKeys(fn ($r) => [$r->id => $r->label()])->all();
    $roleClass = fn ($id) => match ((int) $id) {
        App\Models\User::ROLE_SUPERUSER => 'is-superuser',
        App\Models\User::ROLE_MODERATOR => 'is-moderator',
        default => null,
    };
@endphp

<header class="panel-header">
    <h1 class="panel-title">Usuarios</h1>
    <p class="panel-lead">Busca a cualquier persona registrada, revisa sus aportes y cambia su rol.</p>
</header>

<form class="panel-search" action="{{ route('admin.users.index') }}" method="GET" role="search">
    @if ($role)
        <input type="hidden" name="rol" value="{{ $role }}">
    @endif
    <div class="field panel-search-field">
        <label for="users-q" class="sr-only">Buscar por nombre de usuario o correo</label>
        <div class="panel-search-control">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            <input type="search" name="q" id="users-q" value="{{ $search }}" placeholder="Nombre de usuario o correo…" autocomplete="off">
        </div>
    </div>
    <button type="submit" class="button-outline">Buscar</button>
</form>

<nav class="blog-tags moderation-filters" aria-label="Filtrar por rol">
    <ul>
        @foreach ($filters as $key => $label)
            @php $isActive = (int) $role === (int) $key; @endphp
            <li>
                <a href="{{ route('admin.users.index', array_filter(['rol' => $key, 'q' => $search])) }}"
                    @class(['blog-tag', 'is-active' => $isActive]) @if ($isActive) aria-current="true" @endif>
                    {{ $label }}
                    @php $count = $key === '' ? $counts->sum() : ($counts[$key] ?? 0); @endphp
                    <span class="blog-tag-count" aria-hidden="true">{{ $count }}</span>
                    <span class="sr-only">, {{ $count }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>

@if ($users->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">group</span>
        <p>No hay usuarios que coincidan{{ $search !== '' ? " con «{$search}»" : '' }}.</p>
    </div>
@else
    <div class="panel-table-wrap">
        <table class="panel-table">
            <caption class="sr-only">Usuarios registrados</caption>
            <thead>
                <tr>
                    <th scope="col">Usuario</th>
                    <th scope="col">Rol</th>
                    <th scope="col">Aportes</th>
                    <th scope="col">Registro</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td data-label="Usuario">
                            <a class="panel-table-title" href="{{ route('admin.users.show', $user) }}">{{ $user->username }}</a>
                            <span class="panel-table-sub">{{ $user->email }}</span>
                        </td>
                        <td data-label="Rol">
                            {{-- Bloqueo que no depende del rol elegido: el propio, o el único superusuario --}}
                            @php $blocker = $user->roleChangeBlocker(App\Models\User::ROLE_USER, auth()->user()); @endphp
                            @if ($blocker)
                                <div class="panel-role-cell">
                                    <span @class(['panel-role', $roleClass($user->role_id)])>{{ $user->roleLabel() }}</span>
                                    <span class="panel-table-sub">{{ $blocker }}</span>
                                </div>
                            @else
                                <div class="panel-role-cell">
                                    <span @class(['panel-role', $roleClass($user->role_id)])>{{ $user->roleLabel() }}</span>
                                    {{-- Sin JS lleva al detalle, que tiene el mismo formulario --}}
                                    <a class="button-outline button-small" href="{{ route('admin.users.show', $user) }}#role-title"
                                        data-role-edit data-role-url="{{ route('admin.users.role', $user) }}"
                                        data-role-user="{{ $user->username }}" data-role-current="{{ $user->role_id }}"
                                        aria-label="Editar el rol de {{ $user->username }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                        Editar rol
                                    </a>
                                </div>
                            @endif
                        </td>
                        <td data-label="Aportes">
                            {{ $user->spots_count }} {{ $user->spots_count === 1 ? 'sector' : 'sectores' }} ·
                            {{ $user->entries_count }} {{ $user->entries_count === 1 ? 'entrada' : 'entradas' }} ·
                            {{ $user->comments_count }} {{ $user->comments_count === 1 ? 'comentario' : 'comentarios' }}
                        </td>
                        <td data-label="Registro">
                            <time datetime="{{ $user->created_at?->toIso8601String() }}">{{ $user->created_at?->locale('es')->translatedFormat('j M Y') }}</time>
                            @unless ($user->email_verified_at)
                                <span class="panel-table-sub">Correo sin verificar</span>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-pagination :items="$users" />

    @include('admin.users.partials.role-dialog')
@endif
@endsection
