@extends('layouts.app')

{{-- Editor del topo (resources/js/topo/editor.js): la foto con las líneas en SVG y, al lado, las vías de la zona.
     Los datos van en #topo-editor-data; se guarda todo junto con PUT topos.community.lines (TopoLineController). --}}

@section('content')
@php
    $zoneUrl = route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]);
    $singular = $isBoulder ? 'boulder' : 'vía';
    $plural = $isBoulder ? 'boulders' : 'vías';
    $newLabel = $isBoulder ? 'Nuevo boulder' : 'Nueva vía';
@endphp

<div class="home-band topo-editor-page">
    <div class="contenedor">
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                <li><a href="{{ $zoneUrl }}">{{ $zone->name }}</a></li>
                <li aria-current="page">Topo</li>
            </ol>
        </nav>

        <header class="topo-editor-header">
            <h1 class="detail-title">Topo de {{ $zone->name }}</h1>
            <p class="topo-editor-lead">
                Elige {{ $isBoulder ? 'un boulder' : 'una vía' }} para editar sus datos y su línea: toca la foto desde el pie hacia arriba
                para marcar su recorrido, arrastra los puntos para ajustarlos y toca sobre la línea para agregar uno en medio.
            </p>
            <div class="topo-editor-photos">
                @if ($zoneTopos->count() > 1)
                    <nav class="topo-photo-tabs" aria-label="Fotos del topo">
                        @foreach ($zoneTopos as $item)
                            <a href="{{ route('topos.community.edit', ['spot' => $spot->id, 'zone' => $zone->id, 'topo' => $item->id]) }}"
                                @class(['topo-photo-tab', 'is-active' => $item->id === $topo->id])
                                @if ($item->id === $topo->id) aria-current="page" @endif>
                                Foto {{ $loop->iteration }}{{ $item->caption ? ': ' . $item->caption : '' }}
                            </a>
                        @endforeach
                    </nav>
                @endif
                {{-- Las fotos (agregar, ordenar, cambiar, eliminar) se gestionan en «Editar zona» --}}
                <a class="community-cta-link" href="{{ route('zones.community.edit', ['spot' => $spot->id, 'zone' => $zone->id]) }}#fotos">
                    <span class="material-symbols-rounded" aria-hidden="true">add_photo_alternate</span>
                    <span>Gestionar fotos de la zona</span>
                </a>
            </div>
        </header>

        <noscript>
            <x-form-alert type="error">El editor del topo necesita JavaScript.</x-form-alert>
        </noscript>

        <div class="topo-editor" data-topo-editor hidden>
            <div class="topo-editor-stage">
                <div class="topo-editor-toolbar" role="toolbar" aria-label="Herramientas del editor">
                    <button type="button" class="topo-tool" data-editor-undo aria-label="Deshacer" title="Deshacer (Ctrl+Z)" disabled>
                        <span class="material-symbols-rounded" aria-hidden="true">undo</span>
                    </button>
                    <button type="button" class="topo-tool" data-editor-redo aria-label="Rehacer" title="Rehacer (Ctrl+Shift+Z)" disabled>
                        <span class="material-symbols-rounded" aria-hidden="true">redo</span>
                    </button>
                    <span class="topo-toolbar-sep" aria-hidden="true"></span>
                    <button type="button" class="topo-tool" data-editor-zoom="in" aria-label="Acercar" title="Acercar">
                        <span class="material-symbols-rounded" aria-hidden="true">zoom_in</span>
                    </button>
                    <button type="button" class="topo-tool" data-editor-zoom="out" aria-label="Alejar" title="Alejar">
                        <span class="material-symbols-rounded" aria-hidden="true">zoom_out</span>
                    </button>
                    <button type="button" class="topo-tool" data-editor-zoom="fit" aria-label="Ver la foto completa" title="Ver la foto completa">
                        <span class="material-symbols-rounded" aria-hidden="true">fit_screen</span>
                    </button>
                </div>

                <div class="topo-editor-canvas topo">
                    <svg class="topo-svg" data-editor-svg viewBox="0 0 {{ $topo->width }} {{ $topo->height }}"
                        role="application" aria-label="Foto del topo: toca para marcar puntos de la línea seleccionada" aria-describedby="topo-editor-hint">
                        <image href="{{ $topo->imageUrl() }}" width="{{ $topo->width }}" height="{{ $topo->height }}" />
                        <g data-editor-lines></g>
                        <g data-editor-labels></g>
                        <g data-editor-handles></g>
                    </svg>
                </div>

                {{-- Pegada a la foto: en una columna el panel de la línea queda muy abajo para algo que se usa punto a punto --}}
                <div class="topo-point-bar" role="group" aria-label="Punto seleccionado" data-editor-point-bar hidden>
                    <p class="topo-point-status" data-editor-point-status></p>
                    <div class="topo-point-actions">
                        <button type="button" class="button-outline button-small" data-editor-hidden aria-pressed="false" disabled
                            title="El tramo que empieza en este punto pasa por detrás de un bloque o arbusto">
                            <span class="material-symbols-rounded" aria-hidden="true">visibility_off</span>
                            Tramo oculto
                        </button>
                        <button type="button" class="button-outline button-small" data-editor-delete-point disabled>
                            <span class="material-symbols-rounded" aria-hidden="true">remove</span>
                            Borrar punto
                        </button>
                    </div>
                </div>

                <p class="topo-editor-hint" id="topo-editor-hint" data-editor-hint aria-live="polite"></p>
                @include('partials.topo-legend', ['bands' => collect($editorData['climbs'])->pluck('band')->unique()->values()->all(), 'id' => 'editor'])
            </div>

            <aside class="topo-editor-side">
                <section class="topo-panel" aria-labelledby="topo-climbs-title">
                    <div class="topo-panel-head">
                        <h2 class="topo-panel-title" id="topo-climbs-title">{{ ucfirst($plural) }}</h2>
                        @can('create', $spot->climbClass())
                            <button type="button" class="button-outline button-small" data-editor-new-climb aria-expanded="false" aria-controls="topo-quick-climb">
                                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                                {{ $newLabel }}
                            </button>
                        @endcan
                    </div>

                    {{-- Alta rápida (ClimbEditController@quickStore) --}}
                    <form class="topo-quick-climb" id="topo-quick-climb" data-editor-quick-form hidden novalidate>
                        <div class="field">
                            <label for="quick-name">Nombre {{ $isBoulder ? 'del boulder' : 'de la vía' }}</label>
                            <input type="text" id="quick-name" name="name" maxlength="120" required>
                        </div>
                        <div class="topo-quick-row">
                            <div class="field">
                                <label for="quick-line">N° (opcional)</label>
                                <input type="number" id="quick-line" name="line" min="1" max="999" inputmode="numeric">
                            </div>
                            <div class="field">
                                <label for="quick-grade">Grado</label>
                                <div class="field-select">
                                    <select id="quick-grade" name="grade_id">
                                        <x-grade-options :discipline="$isBoulder ? 'boulder' : 'route'" />
                                    </select>
                                    <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                                </div>
                            </div>
                        </div>
                        <p class="field-error" data-editor-quick-error hidden>
                            <span class="material-symbols-rounded" aria-hidden="true">error</span>
                            <span data-editor-quick-error-text></span>
                        </p>
                        <div class="topo-quick-actions">
                            <button type="button" class="button-outline button-small" data-editor-quick-cancel>Cancelar</button>
                            {{-- Outline: la acción ocre de la pantalla es "Guardar cambios" --}}
                            <button type="submit" class="button-outline button-small">Agregar y dibujar</button>
                        </div>
                    </form>

                    <ul class="topo-climbs" data-editor-climbs></ul>
                    <p class="detail-empty" data-editor-climbs-empty hidden>
                        Todavía no hay {{ $plural }} en esta zona. Agrégalas con «{{ $newLabel }}».
                    </p>
                </section>

                {{-- Opciones de la línea seleccionada --}}
                <section class="topo-panel" data-editor-line-panel hidden aria-labelledby="topo-line-title">
                    <h2 class="topo-panel-title" id="topo-line-title" data-editor-line-title>Línea</h2>

                    {{-- Datos de la vía/boulder: se guardan con "Guardar cambios" (ClimbEditController@quickUpdate) --}}
                    <fieldset class="topo-action-group topo-climb-data" data-editor-climb-data>
                        <legend>Datos {{ $isBoulder ? 'del boulder' : 'de la vía' }}</legend>
                        <div class="field">
                            <label for="climb-name">Nombre</label>
                            <input type="text" id="climb-name" maxlength="120" required data-editor-climb-field="name">
                        </div>
                        <div class="topo-quick-row">
                            <div class="field">
                                <label for="climb-line">N° (opcional)</label>
                                <input type="number" id="climb-line" min="1" max="999" inputmode="numeric" data-editor-climb-field="line">
                            </div>
                            <div class="field">
                                <label for="climb-grade">Grado</label>
                                <div class="field-select">
                                    <select id="climb-grade" data-editor-climb-field="grade_id">
                                        <x-grade-options :discipline="$isBoulder ? 'boulder' : 'route'" />
                                    </select>
                                    <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                                </div>
                            </div>
                        </div>
                    </fieldset>

                    <div class="topo-line-options">
                        <div class="field">
                            <label for="line-start">Inicio</label>
                            <div class="field-select">
                                <select id="line-start" data-editor-marker="start">
                                    <option value="">Sin marca</option>
                                    <option value="foot">Pie de vía (punto)</option>
                                    <option value="sit">Inicio sentado (S)</option>
                                </select>
                                <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                            </div>
                        </div>
                        <div class="field">
                            <label for="line-end">Final</label>
                            <div class="field-select">
                                <select id="line-end" data-editor-marker="end">
                                    <option value="">Sin marca</option>
                                    <option value="anchor">Reunión (XX)</option>
                                    <option value="top">Top (barra)</option>
                                </select>
                                <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                            </div>
                        </div>
                        <div class="field">
                            <label for="line-branch">Variante de</label>
                            <div class="field-select">
                                <select id="line-branch" data-editor-branch>
                                    <option value="">Ninguna (línea propia)</option>
                                </select>
                                <span class="material-symbols-rounded" aria-hidden="true">expand_more</span>
                            </div>
                            <p class="field-hint">El primer punto se pega a la línea de la que nace.</p>
                        </div>
                    </div>

                    <fieldset class="topo-action-group">
                        <legend>Línea</legend>
                        <div class="topo-action-buttons">
                            <button type="button" class="button-outline button-small" data-editor-reset-label disabled>
                                <span class="material-symbols-rounded" aria-hidden="true">restart_alt</span>
                                Número automático
                            </button>
                            <button type="button" class="button-outline button-small button-outline--danger" data-editor-remove-line>
                                <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                Quitar línea
                            </button>
                        </div>
                    </fieldset>
                </section>

            </aside>

            <div class="topo-editor-footer">
                <p class="topo-editor-status" data-editor-status role="status"></p>
                <a class="button-outline" href="{{ $zoneUrl }}">Volver a la zona</a>
                <button type="button" class="button-primary" data-editor-save disabled>
                    <span class="material-symbols-rounded" aria-hidden="true">save</span>
                    Guardar cambios
                </button>
            </div>
        </div>

        <script type="application/json" id="topo-editor-data">@json($editorData)</script>
    </div>
</div>
@endsection

@once
    @push('head')
        {{-- Editor montado por JS: sin copia en la caché de Turbo (al volver atrás se carga de nuevo) --}}
        <meta name="turbo-cache-control" content="no-cache">
    @endpush
@endonce

