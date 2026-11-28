@extends('layouts.app')

@section('content')
@php
    // Vías y boulders se cuentan sea cual sea el tipo: un sector Mixto o Tradicional puede tener ambos
    // (como linesSummary en las cards). Sin ninguno, se muestra la disciplina del tipo con 0.
    $isBoulder = $spot->climbingType?->name === 'Boulder';
    $climbStats = array_filter([
        'Vías' => $totalRoutes || (! $totalBoulders && ! $isBoulder) ? $totalRoutes : null,
        'Boulders' => $totalBoulders || (! $totalRoutes && $isBoulder) ? $totalBoulders : null,
    ], fn ($value) => $value !== null);
    $disciplineLabels = ['route' => 'Vías', 'boulder' => 'Boulders'];
    $access = array_filter([
        'directions_bus' => $spot->bus == '1' ? 'Transporte público' : null,
        'directions_car' => $spot->car == '1' ? 'Auto' : null,
        'directions_bike' => $spot->bike == '1' ? 'Bicicleta' : null,
    ]);
    $mapsUrl = "https://www.google.com/maps/dir/?api=1&destination={$spot->latitude},{$spot->longitude}";
@endphp

<div class="home-band detail-page">
    <div class="contenedor">
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                <li aria-current="page">{{ $spot->name }}</li>
            </ol>
        </nav>

        <header class="detail-header">
            <div class="detail-heading">
                <h1 class="detail-title">{{ $spot->name }}</h1>
                {{-- Toggle de favorito: el JS de likes delega en .like-icon y sincroniza aria-pressed --}}
                <button type="button" @class(['like-icon', 'spot-favorite', 'liked' => $isFavorite]) data-spot-id="{{ $spot->id }}"
                    aria-pressed="{{ $isFavorite ? 'true' : 'false' }}" aria-label="Guardar {{ $spot->name }} en favoritos">
                    <span class="material-symbols-rounded" aria-hidden="true">favorite</span>
                    <span class="spot-favorite-off" aria-hidden="true">Guardar</span>
                    <span class="spot-favorite-on" aria-hidden="true">En favoritos</span>
                </button>
            </div>
            <ul class="detail-chips">
                @if ($spot->climbingType)
                    <li class="detail-chip">{{ $spot->climbingType->name }}</li>
                @endif
                @if ($spot->region)
                    <li class="detail-chip">
                        <span class="material-symbols-rounded" aria-hidden="true">location_on</span>
                        {{ $spot->shortRegion() }}
                    </li>
                @endif
            </ul>
            {{-- Edición comunitaria: verificados editan; moderadores envían a la papelera --}}
            @include('community.partials.edit-actions', [
                'canEdit' => auth()->user()?->can('update', $spot),
                'editUrl' => route('spots.community.edit', $spot->id),
                'editLabel' => 'Editar sector',
                'canDelete' => auth()->user()?->can('delete', $spot),
                'deleteUrl' => route('spots.community.destroy', $spot->id),
                'deleteLabel' => 'Eliminar sector',
                'deleteMessage' => 'El sector, sus zonas y sus vías dejarán de verse. Podrás restaurarlo desde la papelera de moderación.',
                'reportType' => 'spot',
                'reportId' => $spot->id,
                'reportSubject' => 'Sector: ' . $spot->name,
            ])
        </header>

        {{-- WebP 1600 px con versión liviana de 800 px (ImageUploader::storeCover); las fotos antiguas, una sola --}}
        @php $cover = App\Support\ImageUploader::cover(App\Support\ImageUploader::SPOTS, $spot->image); @endphp
        <img class="detail-photo detail-hero-photo" src="{{ $cover['src'] }}" srcset="{{ $cover['srcset'] }}"
            sizes="(max-width: 1240px) 95vw, 1200px" width="1600" height="1200"
            alt="Vista del sector {{ $spot->name }}" fetchpriority="high">

        <div class="detail-layout">
            <div class="detail-main">
                @if (trim(strip_tags($spot->description ?? '')) !== '')
                    <div class="prose">{!! $spot->description !!}</div>
                @endif

                <section class="detail-section" aria-labelledby="zones-title">
                    <div class="detail-section-head">
                        <h2 class="detail-section-title" id="zones-title">Zonas <span class="comments-count">({{ $spot->zones->count() }})</span></h2>
                        @can('create', App\Models\Zone::class)
                            <a class="button-outline button-small" href="{{ route('zones.community.create', $spot->id) }}">
                                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                                Agregar zona
                            </a>
                        @endcan
                    </div>
                    @if ($spot->zones->isEmpty())
                        <p class="detail-empty">Aún no hay zonas cargadas en este sector.</p>
                    @else
                        <ul class="zone-grid">
                            @foreach ($spot->zones as $zone)
                                @php
                                    $zoneLines = collect([
                                        $zone->climbing_routes_count ? $zone->climbing_routes_count . ' ' . ($zone->climbing_routes_count === 1 ? 'vía' : 'vías') : null,
                                        $zone->boulders_count ? $zone->boulders_count . ' ' . ($zone->boulders_count === 1 ? 'boulder' : 'boulders') : null,
                                    ])->filter()->join(' y ');
                                @endphp
                                {{-- Card clickeable entera (link estirado sobre la card) --}}
                                <li class="zone-card">
                                    {{-- Portada: la primera foto del topo (o la foto antigua si la zona aún no tiene topo) --}}
                                    @if ($cover = $zone->coverUrl(thumb: true))
                                        <img src="{{ $cover }}" alt="" loading="lazy">
                                    @else
                                        <span class="zone-card-placeholder material-symbols-rounded" aria-hidden="true">landscape</span>
                                    @endif
                                    <div class="zone-card-body">
                                        <h3><a class="zone-card-link" href="{{ route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]) }}">{{ $zone->name }}</a></h3>
                                        <p>{{ $zoneLines ?: 'Sin líneas cargadas aún' }}</p>
                                    </div>
                                    <span class="material-symbols-rounded zone-card-arrow" aria-hidden="true">chevron_right</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @include('community.partials.last-edit')

                @include('partials.comments', ['comments' => $comments, 'storeRoute' => route('comment.store.spot', $spot)])
            </div>

            {{-- Datos prácticos: aside sticky en escritorio; en móvil va debajo de la foto (orden de la grilla) --}}
            <aside class="detail-aside" aria-label="Datos del sector">
                <dl class="detail-stats">
                    <div>
                        <dt>Zonas</dt>
                        <dd>{{ $spot->zones->count() }}</dd>
                    </div>
                    @foreach ($climbStats as $label => $total)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $total }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- Rango de grados en el sistema preferido del usuario (Spot::gradeRangesFor), como en las cards --}}
                @if ($gradeRanges)
                    <div class="detail-grades">
                        <p class="detail-aside-label">Grados</p>
                        <ul>
                            @foreach ($gradeRanges as $discipline => $range)
                                <li><span>{{ $disciplineLabels[$discipline] ?? '' }}</span> {{ $range }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($access)
                    <div class="detail-access">
                        <p class="detail-aside-label">Cómo se llega</p>
                        <ul>
                            @foreach ($access as $icon => $label)
                                <li>
                                    <span class="material-symbols-rounded" aria-hidden="true">{{ $icon }}</span>
                                    {{ $label }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <a class="button-primary detail-directions" href="{{ $mapsUrl }}" target="_blank" rel="noopener">
                    <span class="material-symbols-rounded" aria-hidden="true">directions</span>
                    Cómo llegar
                    <span class="sr-only">(abre Google Maps)</span>
                </a>
            </aside>
        </div>

        <div class="detail-footer">
            <a href="{{ route('public.spots') }}" class="button-outline">Ver todos los sectores</a>
        </div>
    </div>
</div>
@endsection
