{{-- Etiquetas del blog (Admin\EntryCategoryController@index). Se crean solas al escribir artículos;
     aquí se curan: renombrar (diálogo de catálogo), fusionar duplicadas y eliminar. Cada fila sugiere
     posibles duplicadas (plural o error de tipeo) con un botón para fusionar directo. --}}
@extends('layouts.panel', ['title' => 'Etiquetas del blog'])

@section('panel')
<header class="panel-header">
    <h1 class="panel-title">Etiquetas del blog</h1>
    <p class="panel-lead">Las etiquetas se crean al escribir artículos y no se repiten aunque cambien mayúsculas o tildes. Aquí puedes renombrarlas, fusionar las que significan lo mismo y eliminar las que sobran.</p>
</header>

<form class="panel-search" action="{{ route('admin.tags.index') }}" method="GET" role="search">
    @if ($unused)
        <input type="hidden" name="estado" value="sin-uso">
    @endif
    <div class="field panel-search-field">
        <label for="tags-q" class="sr-only">Buscar etiqueta</label>
        <div class="panel-search-control">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            <input type="search" name="q" id="tags-q" value="{{ $search }}" placeholder="Nombre de la etiqueta…" autocomplete="off">
        </div>
    </div>
    <button type="submit" class="button-outline">Buscar</button>
</form>

<x-filter-chips label="Uso" :items="[
    ['label' => 'Todas', 'url' => route('admin.tags.index', array_filter(['q' => $search])), 'active' => ! $unused, 'count' => $counts['todas']],
    ['label' => 'Sin uso', 'url' => route('admin.tags.index', array_filter(['q' => $search, 'estado' => 'sin-uso'])), 'active' => $unused, 'count' => $counts['sin-uso']],
]" />

@if ($tags->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">sell</span>
        <p>No hay etiquetas {{ $unused ? 'sin uso' : '' }} que coincidan{{ $search !== '' ? " con «{$search}»" : '' }}.</p>
    </div>
@else
    <div class="panel-table-wrap">
        <table class="panel-table">
            <caption class="sr-only">Etiquetas del blog</caption>
            <thead>
                <tr>
                    <th scope="col">Etiqueta</th>
                    <th scope="col">Artículos</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tags as $tag)
                    <tr>
                        <td data-label="Etiqueta">
                            @if ($tag->entries_count)
                                <a class="panel-table-title" href="{{ route('public.blog', ['etiqueta' => $tag->id]) }}">{{ $tag->category_name }}</a>
                            @else
                                <span class="panel-table-title">{{ $tag->category_name }}</span>
                                <span class="panel-table-sub">Sin uso</span>
                            @endif
                            @foreach ($similar[$tag->id] as $twin)
                                <form method="POST" action="{{ route('admin.tags.merge', $tag) }}" class="tag-twin"
                                    data-confirm data-confirm-title="¿Fusionar «{{ $tag->category_name }}» en «{{ $twin->category_name }}»?"
                                    data-confirm-text="Sus artículos pasan a «{{ $twin->category_name }}» y «{{ $tag->category_name }}» se elimina."
                                    data-confirm-action="Fusionar" data-confirm-icon="merge" data-confirm-tone="primary">
                                    @csrf
                                    <input type="hidden" name="target_id" value="{{ $twin->id }}">
                                    <span class="panel-table-sub">¿Igual a «{{ $twin->category_name }}»?</span>
                                    <button type="submit" class="tag-twin-button">Fusionar en «{{ $twin->category_name }}»</button>
                                </form>
                            @endforeach
                        </td>
                        <td data-label="Artículos">{{ $tag->entries_count }}</td>
                        <td data-label="Acciones">
                            <div class="panel-row-actions">
                                <button type="button" class="button-outline button-small" data-catalog-edit
                                    data-catalog-url="{{ route('admin.tags.update', $tag) }}"
                                    data-catalog-values="{{ json_encode(['name' => $tag->category_name]) }}"
                                    aria-label="Renombrar {{ $tag->category_name }}">
                                    <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                    Renombrar
                                </button>
                                @if ($allTags->count() > 1)
                                    <button type="button" class="button-outline button-small" data-tag-merge
                                        data-tag-merge-url="{{ route('admin.tags.merge', $tag) }}"
                                        data-tag-merge-id="{{ $tag->id }}" data-tag-merge-name="{{ $tag->category_name }}"
                                        aria-label="Fusionar {{ $tag->category_name }} en otra etiqueta">
                                        <span class="material-symbols-rounded" aria-hidden="true">merge</span>
                                        Fusionar
                                    </button>
                                @endif
                                <form method="POST" action="{{ route('admin.tags.destroy', $tag) }}"
                                    data-confirm data-confirm-title="¿Eliminar «{{ $tag->category_name }}»?"
                                    data-confirm-text="{{ $tag->entries_count ? "Se quita de {$tag->entries_count} " . ($tag->entries_count === 1 ? 'artículo' : 'artículos') . '; los artículos no se borran.' : 'No la usa ningún artículo.' }} No se puede deshacer."
                                    data-confirm-action="Eliminar" data-confirm-icon="delete">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button-outline button-small button-danger-outline" aria-label="Eliminar {{ $tag->category_name }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-pagination :items="$tags" />
@endif

{{-- Renombrar: diálogo de catálogo (solo edición; las etiquetas nuevas nacen al escribir artículos) --}}
<x-catalog-dialog :store-url="route('admin.tags.index')" icon="sell"
    title-new="Renombrar etiqueta" title-edit="Renombrar etiqueta" submit-new="Guardar" submit-edit="Guardar">
    <x-field name="name" label="Nombre" maxlength="{{ App\Models\EntryCategory::MAX_LENGTH }}" required autocomplete="off" />
</x-catalog-dialog>

{{-- Fusionar: elegir la etiqueta destino (initTagMergeDialog en app.js) --}}
<dialog class="confirm-dialog report-dialog role-dialog" data-tag-merge-dialog aria-labelledby="tag-merge-title">
    <form method="POST" class="report-dialog-body" data-tag-merge-form>
        @csrf
        <header class="report-dialog-head">
            <span class="material-symbols-rounded report-dialog-icon" aria-hidden="true">merge</span>
            <div>
                <h2 class="report-dialog-title" id="tag-merge-title">Fusionar etiqueta</h2>
                <p class="report-dialog-subject" data-tag-merge-source></p>
            </div>
        </header>

        <x-field name="target_id" label="Fusionar en" as="select" required data-tag-merge-select>
            <option value="" disabled selected>Elige una etiqueta</option>
            @foreach ($allTags as $option)
                <option value="{{ $option->id }}">{{ $option->category_name }}</option>
            @endforeach
        </x-field>

        <p class="report-dialog-note">Sus artículos pasan a la etiqueta elegida y esta se elimina.</p>

        <div class="confirm-dialog-actions report-dialog-actions">
            <button type="button" class="button-outline" data-tag-merge-cancel>Cancelar</button>
            <button type="submit" class="button-primary">Fusionar</button>
        </div>
    </form>
</dialog>
@endsection
