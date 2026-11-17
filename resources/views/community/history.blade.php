@extends('layouts.app')

@section('content')
@php
    // Tres modos: historial de un sector ($spot), aportes de un usuario ($user) o actividad de todo el sitio
    $user ??= null;
    $spot ??= null;
@endphp

<div class="home-band detail-page">
    <div class="contenedor history-page">
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                @if ($user)
                    <li><a href="{{ route('profile.index', $user->id) }}">{{ $user->username }}</a></li>
                    <li aria-current="page">Aportes</li>
                @else
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                @endif
                @if ($user)
                @elseif ($spot)
                    @if ($spot->trashed())
                        <li>{{ $spot->name }}</li>
                    @else
                        <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                    @endif
                    <li aria-current="page">Historial</li>
                @else
                    <li aria-current="page">Actividad reciente</li>
                @endif
            </ol>
        </nav>

        <header class="detail-header">
            <h1 class="detail-title">{{ $user ? 'Aportes de ' . $user->username : ($spot ? 'Historial de ' . $spot->name : 'Actividad reciente') }}</h1>
            <p class="history-lead">
                @if ($user)
                    Sectores, zonas y vías que {{ $user->username }} ha sumado o mejorado en Summit Horns.
                @else
                    Summit Horns lo mantiene la comunidad: cada cambio queda registrado con quién lo hizo y cuándo.
                @endif
                @if ($spot && $spot->trashed())
                    <strong>Este sector está en la papelera.</strong>
                @endif
            </p>
        </header>

        @if ($user && Auth::user()?->canModerate() && $activities->isNotEmpty())
            {{-- Moderación: revertir en bloque (vandalismo). Cada cambio queda en el historial y se puede deshacer. --}}
            <details class="history-bulk">
                <summary>
                    <span class="material-symbols-rounded" aria-hidden="true">undo</span>
                    Revertir aportes de {{ $user->username }}
                </summary>
                <form method="POST" action="{{ route('profile.contributions.revert', $user->id) }}" class="history-bulk-form"
                    data-confirm data-confirm-title="¿Revertir los aportes de {{ $user->username }}?"
                    data-confirm-text="Se revierten sus ediciones (de la más nueva a la más vieja) según el filtro elegido. Los campos que otra persona editó después no se tocan. Cada cambio queda en el historial y se puede deshacer."
                    data-confirm-action="Revertir aportes" data-confirm-icon="undo" data-confirm-tone="primary">
                    @csrf
                    <div class="history-bulk-fields">
                        <x-field name="spot_id" label="Sector" as="select">
                            <option value="">Todos los sectores</option>
                            @foreach ($userSpots as $userSpot)
                                <option value="{{ $userSpot->id }}">{{ $userSpot->name }}</option>
                            @endforeach
                        </x-field>
                        <x-field name="since" label="Desde (opcional)" type="date" :max="now()->toDateString()" />
                    </div>
                    <label class="history-check">
                        <input type="checkbox" name="trash_created" value="1">
                        También enviar a la papelera lo que creó
                    </label>
                    <div>
                        <button type="submit" class="button-outline button-small">
                            <span class="material-symbols-rounded" aria-hidden="true">undo</span>
                            Revertir aportes
                        </button>
                    </div>
                </form>
            </details>
            @include('partials.confirm-dialog')
        @endif

        @if ($activities->isEmpty())
            <p class="detail-empty">{{ $user ? $user->username . ' aún no tiene aportes.' : 'Todavía no hay cambios registrados.' }}</p>
        @else
            <ol class="history-list">
                @foreach ($activities as $activity)
                    @include('community.partials.activity-item', ['showUser' => ! $user, 'showSpot' => ! $spot])
                @endforeach
            </ol>

            <x-pagination :items="$activities" />
        @endif

        <div class="detail-footer">
            @if ($user)
                <a href="{{ route('profile.index', $user->id) }}" class="button-outline">Volver al perfil</a>
            @elseif ($spot && ! $spot->trashed())
                <a href="{{ route('public.spot', $spot->id) }}" class="button-outline">Volver a {{ $spot->name }}</a>
            @else
                <a href="{{ route('public.spots') }}" class="button-outline">Ver sectores</a>
            @endif
        </div>
    </div>
</div>
@endsection
