@extends('layouts.app')

@section('content')
<div class="home-band spots-page">
    <div class="contenedor">
        <h1 class="band-title">Sectores de escalada</h1>
        {{-- Edición comunitaria: verificados suman sectores; al resto se le explica cómo --}}
        <div class="community-cta">
            @can('create', App\Models\Spot::class)
                <a class="button-primary" href="{{ route('spots.community.create') }}">
                    <span class="material-symbols-rounded" aria-hidden="true">add</span>
                    Agregar sector
                </a>
            @else
                @auth
                    <p class="community-cta-note">Verifica tu correo para sumar y editar sectores.</p>
                @else
                    <p class="community-cta-note"><a href="{{ route('login') }}">Inicia sesión</a> para sumar y editar sectores.</p>
                @endauth
            @endcan
            <a class="community-cta-link" href="{{ route('activity.index') }}">
                <span class="material-symbols-rounded" aria-hidden="true">history</span>
                <span>Actividad reciente</span>
            </a>
        </div>
        @if ($totalSpots === 0)
            <p class="band-lead">Aún no hay sectores publicados.</p>
            {{-- Verificado → directo al formulario; el resto → a la invitación de abajo (crear cuenta / verificar) --}}
            <div class="band-actions">
                <a href="{{ auth()->user()?->can('create', App\Models\Spot::class) ? route('spots.community.create') : '#colabora' }}" class="button-outline">Suma el primero</a>
            </div>
        @else
            {{-- Sin número: el conteo de resultados, justo debajo, ya lo dice --}}
            <p class="band-lead">Accesos, zonas, líneas y grados, documentados por escaladores.</p>

            @php
                $filtersActive = request()->filled('q') || request()->filled('types') || request()->filled('access') || request()->filled('regions');
                $accessOptions = ['bus' => 'Transporte público', 'car' => 'Auto', 'bike' => 'Bicicleta'];
                $checkedCount = count((array) request('types', [])) + count((array) request('access', [])) + count((array) request('regions', []));
            @endphp

            {{-- El landmark de búsqueda es solo la barra: los resultados (cards, favoritos) no son parte de la búsqueda --}}
            <form class="spots-filters" data-spots-filters action="{{ route('public.spots') }}" method="GET">
                <div class="spots-filters-bar" role="search" aria-label="Buscar sectores">
                    <div class="field spots-search">
                        <label for="spots-q">Buscar sector</label>
                        <div class="spots-search-control">
                            <span class="material-symbols-rounded" aria-hidden="true">search</span>
                            <input type="search" name="q" id="spots-q" value="{{ request('q') }}" placeholder="Nombre, región, descripción…" autocomplete="off">
                        </div>
                    </div>
                    <button type="button" class="button-outline spots-filters-toggle" data-spots-toggle aria-expanded="false" aria-controls="spots-filter-panel">
                        <span class="material-symbols-rounded" aria-hidden="true">tune</span>
                        Filtros
                        <span class="spots-filters-count" data-spots-count-badge @if (!$checkedCount) hidden @endif>
                            {{ $checkedCount }}<span class="sr-only"> activos</span>
                        </span>
                    </button>
                </div>

                <div class="spots-layout">
                    <div class="spots-filter-backdrop" data-spots-backdrop></div>

                    <aside class="spots-filter-panel" id="spots-filter-panel" data-spots-panel aria-label="Filtros de sectores">
                        <div class="spots-filter-head">
                            <p>Filtros</p>
                            <button type="button" class="spots-filter-close" data-spots-close aria-label="Cerrar filtros">
                                <span class="material-symbols-rounded" aria-hidden="true">close</span>
                            </button>
                        </div>

                        @if ($climbingTypes->isNotEmpty())
                            <fieldset class="spots-filter-group">
                                <legend>Tipo de escalada</legend>
                                @foreach ($climbingTypes as $type)
                                    <label class="check">
                                        <input type="checkbox" name="types[]" value="{{ $type->id }}" @checked(in_array($type->id, (array) request('types', [])))>
                                        <span>{{ $type->name }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        @endif

                        <fieldset class="spots-filter-group">
                            <legend>Acceso</legend>
                            @foreach ($accessOptions as $value => $label)
                                <label class="check">
                                    <input type="checkbox" name="access[]" value="{{ $value }}" @checked(in_array($value, (array) request('access', [])))>
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </fieldset>

                        @if ($regions->isNotEmpty())
                            <fieldset class="spots-filter-group">
                                <legend>Región</legend>
                                @foreach ($regions as $region)
                                    <label class="check">
                                        <input type="checkbox" name="regions[]" value="{{ $region }}" @checked(in_array($region, (array) request('regions', [])))>
                                        {{-- El value es el texto completo (filtra por igualdad); la etiqueta, sin el país, como en las cards --}}
                                        <span>{{ trim(Str::before($region, ',')) }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        @endif

                        <div class="spots-filter-actions">
                            <a href="{{ route('public.spots') }}" class="button-outline spots-clear" data-spots-clear @if (!$filtersActive) hidden @endif>Limpiar filtros</a>
                            <button type="submit" class="button-primary spots-apply" data-spots-apply>Aplicar filtros</button>
                        </div>
                    </aside>

                    <div class="spots-results-container" data-spots-results-container>
                        <h2 class="sr-only">Resultados</h2>
                        {{-- Conteo fuera del bloque que se reemplaza: así el lector de pantalla anuncia cada cambio.
                             tabindex -1: recibe el foco al paginar (el link clickeado desaparece) --}}
                        <p class="spots-results" role="status" tabindex="-1" data-spots-count>{{ $spots->total() === 1 ? '1 sector encontrado' : $spots->total() . ' sectores encontrados' }}</p>
                        <div data-spots-results>
                            @include('public.spotsresults')
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

@include('partials.invite-band', ['title' => '¿Falta un sector en la guía?'])
@endsection
