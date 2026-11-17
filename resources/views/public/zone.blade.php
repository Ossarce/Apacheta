@extends('layouts.app')

@section('content')
@php
    $singular = $isBoulder ? 'boulder' : 'vía';
    $plural = $isBoulder ? 'boulders' : 'vías';
    $countText = fn ($n) => $n . ' ' . ($n === 1 ? $singular : $plural);
    $emptyText = $isBoulder ? 'Todavía no hay boulders cargados en esta zona.' : 'Todavía no hay vías cargadas en esta zona.';
    $noMatchText = $isBoulder ? 'Ningún boulder coincide con los filtros.' : 'Ninguna vía coincide con los filtros.';
    // Quill guarda "<p><br></p>" cuando el campo queda vacío
    $hasDetails = trim(strip_tags($zone->details ?? '')) !== '';
    // Edición comunitaria
    $climbClass = $isBoulder ? App\Models\Boulder::class : App\Models\ClimbingRoute::class;
    $canEditClimbs = auth()->user()?->can('update', $climbClass) ?? false;
    $canDeleteClimbs = auth()->user()?->can('delete', $climbClass) ?? false;
@endphp

<div class="home-band detail-page">
    <div class="contenedor">
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                <li aria-current="page">{{ $zone->name }}</li>
            </ol>
        </nav>

        <header class="detail-header">
            <h1 class="detail-title">{{ $zone->name }}</h1>
            <ul class="detail-chips">
                <li class="detail-chip">Zona de {{ $spot->name }}</li>
                @if ($spot->climbingType)
                    <li class="detail-chip">{{ $spot->climbingType->name }}</li>
                @endif
                <li class="detail-chip">{{ $countText($climbs->count()) }}</li>
            </ul>
            @include('community.partials.edit-actions', [
                'canEdit' => auth()->user()?->can('update', $zone),
                'editUrl' => route('zones.community.edit', ['spot' => $spot->id, 'zone' => $zone->id]),
                'editLabel' => 'Editar zona',
                'canDelete' => auth()->user()?->can('delete', $zone),
                'deleteUrl' => route('zones.community.destroy', ['spot' => $spot->id, 'zone' => $zone->id]),
                'deleteLabel' => 'Eliminar zona',
                'deleteMessage' => 'La zona y sus ' . $plural . ' dejarán de verse. Podrás restaurarla desde la papelera de moderación.',
                'reportType' => 'zone',
                'reportId' => $zone->id,
                'reportSubject' => 'Zona: ' . $zone->name,
            ])
        </header>

        <div class="zone-detail">
            {{-- Con topo: las fotos limpias con sus líneas (partials/topo). Sin topo: la foto de la zona --}}
            @if ($topos->isNotEmpty())
                @php $canEditTopo = auth()->user()?->can('update', $topos->first()) ?? false; @endphp
                <div class="topos">
                    @foreach ($topos as $topo)
                        @include('partials.topo', ['topo' => $topo, 'zone' => $zone, 'canEditTopo' => $canEditTopo, 'eager' => $loop->first])
                    @endforeach
                    @include('partials.topo-legend', [
                        'bands' => $topos->flatMap->lines->map(fn ($line) => $line->climbable?->grade?->band() ?? 'none')->unique()->values()->all(),
                    ])
                </div>
            @elseif ($zone->image)
                {{-- Zona antigua sin topo: su foto anterior (con las líneas dibujadas dentro) --}}
                <img class="detail-photo" src="{{ $zone->legacyImageUrl() }}" alt="Vista de la zona {{ $zone->name }}">
            @endif
            {{-- Las fotos se gestionan en un solo lugar: «Editar zona» → Fotos del topo. Aquí solo el acceso --}}
            @can('update', $zone)
                <div class="topo-zone-actions">
                    <a class="button-outline button-small" href="{{ $topos->isNotEmpty()
                        ? route('zones.community.edit', ['spot' => $spot->id, 'zone' => $zone->id]) . '#fotos'
                        : route('topos.community.create', ['spot' => $spot->id, 'zone' => $zone->id]) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">add_photo_alternate</span>
                        {{ $topos->isNotEmpty() ? 'Fotos del topo' : 'Crear topo con líneas' }}
                    </a>
                </div>
            @endcan

            @if ($hasDetails)
                <div class="prose">{!! $zone->details !!}</div>
            @endif

            <section class="detail-section" aria-labelledby="climbs-title">
                <div class="detail-section-head">
                    <h2 class="detail-section-title" id="climbs-title">{{ ucfirst($plural) }}</h2>
                    @can('create', $climbClass)
                        {{-- Con topo, agregar una vía es dibujarla: abre el editor con el formulario de vía nueva --}}
                        <a class="button-outline button-small" href="{{ $topos->isNotEmpty()
                            ? route('topos.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $topos->first()->id, 'nueva' => 1])
                            : route('climbs.community.create', ['spot' => $spot->id, 'zone' => $zone->id]) }}">
                            <span class="material-symbols-rounded" aria-hidden="true">add</span>
                            Agregar {{ $singular }}
                        </a>
                    @endcan
                </div>

                @if ($climbs->isEmpty())
                    <p class="detail-empty">{{ $emptyText }}</p>
                @else
                    {{-- Buscador, rango de grado, banda y orden en el cliente (initClimbList en app.js).
                         Sin JS: tabla completa por línea (la barra y los botones de banda no se muestran). --}}
                    <div class="climb-tools" data-climb-tools hidden>
                        <div class="field climb-search">
                            <label for="climb-search">Buscar {{ $singular }}</label>
                            <div class="spots-search-control">
                                <span class="material-symbols-rounded" aria-hidden="true">search</span>
                                <input type="search" id="climb-search" placeholder="Nombre…" autocomplete="off" data-climb-search>
                            </div>
                        </div>
                        @if ($gradeSteps->count() > 1)
                            <fieldset class="field climb-range">
                                <legend>Grado</legend>
                                <div class="climb-range-fields">
                                    <div class="field-select">
                                        <label for="climb-grade-min" class="sr-only">Grado desde</label>
                                        <select id="climb-grade-min" data-climb-min>
                                            <option value="">Desde</option>
                                            @foreach ($gradeSteps as $difficulty => $label)
                                                <option value="{{ $difficulty }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                                    </div>
                                    <span class="climb-range-sep" aria-hidden="true">–</span>
                                    <div class="field-select">
                                        <label for="climb-grade-max" class="sr-only">Grado hasta</label>
                                        <select id="climb-grade-max" data-climb-max>
                                            <option value="">Hasta</option>
                                            @foreach ($gradeSteps as $difficulty => $label)
                                                <option value="{{ $difficulty }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                                    </div>
                                </div>
                            </fieldset>
                        @endif
                        <div class="field climb-sort">
                            <label for="climb-sort">Ordenar por</label>
                            <div class="field-select">
                                <select id="climb-sort" data-climb-sort>
                                    <option value="line">Línea</option>
                                    <option value="grade">Grado (de menor a mayor)</option>
                                    <option value="grade-desc">Grado (de mayor a menor)</option>
                                    <option value="name">Nombre</option>
                                </select>
                                <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                            </div>
                        </div>
                    </div>

                    {{-- Distribución por banda de dificultad. Con JS cada columna (con datos) es un botón que filtra por su banda --}}
                    @php $maxBand = max(array_column($gradeBands, 'count')); @endphp
                    @if ($climbs->count() > 1)
                        <figure class="grade-dist" aria-labelledby="grade-dist-title">
                            <figcaption class="grade-dist-title" id="grade-dist-title">
                                Distribución por dificultad
                                <span class="grade-dist-hint" data-climb-band-hint hidden>· toca una barra para filtrar</span>
                            </figcaption>
                            <ul class="grade-dist-bars">
                                @foreach ($gradeBands as $key => $band)
                                    @continue($key === 'none' && $band['count'] === 0)
                                    <li>
                                        <button type="button" class="grade-dist-bar is-{{ $key }}" data-climb-band="{{ $key }}"
                                            aria-pressed="false" data-count="{{ $band['count'] }}" disabled
                                            style="--share: {{ $maxBand ? round($band['count'] / $maxBand * 100) : 0 }}%"
                                            title="{{ $band['label'] }}: {{ $countText($band['count']) }}">
                                            <span class="grade-dist-count">{{ $band['count'] }}</span>
                                            <span class="grade-dist-track" aria-hidden="true"><span class="grade-dist-fill"></span></span>
                                            <span class="grade-dist-label">{{ $band['label'] }}<span class="sr-only">: {{ $countText($band['count']) }}</span></span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </figure>
                    @endif

                    <div class="climb-count-row">
                        <p class="climb-count" role="status" data-climb-count>{{ $countText($climbs->count()) }}</p>
                        <button type="button" class="comment-action climb-clear" data-climb-clear hidden>
                            <span class="material-symbols-rounded" aria-hidden="true">filter_alt_off</span>
                            Quitar filtros
                        </button>
                    </div>

                    {{-- Tabla real (lectores de pantalla); en móvil cada fila se ve como tarjeta --}}
                    <table class="climb-list" data-climb-list data-singular="{{ $singular }}" data-plural="{{ $plural }}">
                        <caption class="sr-only">{{ ucfirst($plural) }} de la zona {{ $zone->name }}</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="climb-line-col">N°</th>
                                <th scope="col">Nombre</th>
                                <th scope="col">Grado</th>
                                <th scope="col">Abridor</th>
                                <th scope="col" class="climb-actions-col"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($climbs as $climb)
                                {{-- data-grade = dificultad (escala común de la disciplina; ordenar por texto daría "5.10a" < "5.9"). Sin grado: vacío, va al final --}}
                                <tr id="via-{{ $climb->id }}" data-climb-id="{{ $climb->id }}" data-line="{{ $climb->line ?? '' }}" data-grade="{{ $climb->grade?->difficulty ?? '' }}"
                                    data-band="{{ $climb->grade?->band() ?? 'none' }}" data-name="{{ Str::lower($climb->name) }}">
                                    <td class="climb-line">
                                        @if ($climb->line)
                                            <span class="climb-line-badge"><span class="sr-only">Línea </span>{{ $climb->line }}</span>
                                        @else
                                            <span class="climb-line-badge is-empty" aria-label="Sin número de línea">–</span>
                                        @endif
                                    </td>
                                    <th scope="row" class="climb-name">{{ $climb->name }}</th>
                                    <td class="climb-grade"><x-grade :grade="$climb->grade" /></td>
                                    <td class="climb-setter"><span class="climb-label" aria-hidden="true">Abridor:</span> {{ $climb->getSetterName() }}</td>
                                    <td class="climb-actions">
                                        @if ($canEditClimbs)
                                            {{-- Con topo, la vía (datos y línea) se edita en el editor; sin topo, en el formulario --}}
                                            @php
                                                $editTopo = $climbTopo[$climb->id] ?? $topos->first()?->id;
                                                $editClimbUrl = $editTopo
                                                    ? route('topos.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $editTopo, 'via' => $climb->id])
                                                    : route('climbs.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'climb' => $climb->id]);
                                                $editClimbLabel = $editTopo ? "Editar {$climb->name} en el topo" : "Editar {$climb->name}";
                                            @endphp
                                            <a class="comment-action" href="{{ $editClimbUrl }}" aria-label="{{ $editClimbLabel }}" title="{{ $editTopo ? 'Editar en el topo' : 'Editar' }}">
                                                <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                            </a>
                                        @endif
                                        @include('community.partials.report-button', [
                                            'type' => $climb->getMorphClass(),
                                            'id' => $climb->id,
                                            'subject' => ucfirst($singular) . ': ' . $climb->name,
                                            'variant' => 'icon',
                                        ])
                                        @if ($canDeleteClimbs)
                                            <form method="POST" action="{{ route('climbs.community.destroy', ['spot' => $spot->id, 'zone' => $zone->id, 'climb' => $climb->id]) }}"
                                                data-confirm data-confirm-title="¿Eliminar {{ $climb->name }}?"
                                                data-confirm-text="Dejará de verse en la zona. Podrás restaurarlo desde la papelera de moderación."
                                                data-confirm-action="Eliminar">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="comment-action comment-delete" aria-label="Eliminar {{ $climb->name }}" title="Eliminar">
                                                    <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="detail-empty climb-no-results" data-climb-empty hidden>{{ $noMatchText }}</p>
                @endif
            </section>

            @if ($otherZones->isNotEmpty())
                <section class="detail-section" aria-labelledby="other-zones-title">
                    <h2 class="detail-section-title" id="other-zones-title">Otras zonas de {{ $spot->name }}</h2>
                    <ul class="zone-pills">
                        @foreach ($otherZones as $other)
                            <li><a href="{{ route('public.zone', ['spot' => $spot->id, 'zone' => $other->id]) }}">{{ $other->name }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @include('community.partials.last-edit')

            @if ($canDeleteClimbs)
                @include('partials.confirm-dialog')
            @endif

            <div class="detail-footer">
                <a href="{{ route('public.spot', $spot->id) }}" class="button-outline">Volver a {{ $spot->name }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
