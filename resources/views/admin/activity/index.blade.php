{{-- Actividad (Admin\ActivityController): todo el activity_log, con filtros por visibilidad (pública / solo
     administración), tipo de elemento y usuario. Cada registro usa el mismo partial que el historial público. --}}
@extends('layouts.panel', ['title' => 'Actividad'])

@section('panel')
@php
    $query = array_filter(['visibilidad' => $visibility, 'tipo' => $type, 'q' => $search]);
    $url = fn (array $changes) => route('admin.activity.index', array_filter(array_merge($query, $changes)));
@endphp

<header class="panel-header">
    <h1 class="panel-title">Actividad</h1>
    <p class="panel-lead">Cada cambio del sitio con quién lo hizo y cuándo. La actividad <strong>pública</strong> (sectores, zonas, vías y boulders) también la ve la comunidad; la de <strong>administración</strong> (grados, sistemas de graduación y tipos de escalada) solo aparece aquí.</p>
</header>

<form class="panel-search" action="{{ route('admin.activity.index') }}" method="GET" role="search">
    @foreach (array_diff_key($query, ['q' => true]) as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <div class="field panel-search-field">
        <label for="activity-q" class="sr-only">Buscar por nombre de usuario</label>
        <div class="panel-search-control">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            <input type="search" name="q" id="activity-q" value="{{ $search }}" placeholder="Nombre de usuario…" autocomplete="off">
        </div>
    </div>
    <button type="submit" class="button-outline">Buscar</button>
</form>

<div class="panel-filters">
    <x-filter-chips show-label label="Visibilidad" :items="[
        ['label' => 'Toda', 'url' => $url(['visibilidad' => null]), 'active' => ! $visibility, 'count' => $counts->sum()],
        ['label' => 'Pública', 'url' => $url(['visibilidad' => 'public']), 'active' => $visibility === 'public', 'count' => $counts['public'] ?? 0],
        ['label' => 'Administración', 'url' => $url(['visibilidad' => 'admin']), 'active' => $visibility === 'admin', 'count' => $counts['admin'] ?? 0],
    ]" />

    <x-filter-chips show-label label="Elemento" :items="collect(['' => 'Todos'] + App\Http\Controllers\Admin\ActivityController::SUBJECT_FILTERS)->map(fn ($label, $key) => [
        'label' => $label,
        'url' => $url(['tipo' => $key ?: null]),
        'active' => (string) $type === (string) $key,
    ])->values()->all()" />
</div>

@if ($activities->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">history</span>
        <p>No hay cambios que coincidan con los filtros.</p>
    </div>
@else
    <ol class="history-list">
        @foreach ($activities as $activity)
            @include('community.partials.activity-item', ['showUser' => true, 'showSpot' => true])
        @endforeach
    </ol>

    <x-pagination :items="$activities" />
@endif
@endsection
