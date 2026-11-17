{{-- Área de moderación (moderadores y superusuarios): cabecera + pestañas Reportes / Papelera.
     Las vistas hijas llenan @section('moderation'). Estilos en scss/layout/_moderation.scss. --}}
@extends('layouts.app')

@section('content')
<div class="home-band detail-page">
    <div class="contenedor moderation-page">
        <header class="detail-header moderation-header">
            <h1 class="detail-title">Moderación</h1>
            <p class="history-lead">
                Revisa lo que la comunidad reporta y recupera lo que se eliminó. Todo lo que hagas queda en el
                <a href="{{ route('activity.index') }}">historial de actividad</a>.
            </p>
        </header>

        <nav class="moderation-tabs" aria-label="Secciones de moderación">
            <a href="{{ route('moderation.reports') }}" @class(['is-active' => request()->routeIs('moderation.reports')])
                @if (request()->routeIs('moderation.reports')) aria-current="page" @endif>
                <span class="material-symbols-rounded" aria-hidden="true">flag</span>
                Reportes
                @if ($pending = App\Models\Report::pendingSubjectsCount())
                    <span class="moderation-tab-count">{{ $pending }}<span class="sr-only"> con reportes pendientes</span></span>
                @endif
            </a>
            <a href="{{ route('moderation.trash') }}" @class(['is-active' => request()->routeIs('moderation.trash')])
                @if (request()->routeIs('moderation.trash')) aria-current="page" @endif>
                <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                Papelera
            </a>
        </nav>

        @yield('moderation')
    </div>
</div>

@include('partials.confirm-dialog')
@endsection
