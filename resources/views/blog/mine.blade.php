{{-- Mis artículos (Blog\EntryController@mine): los artículos propios, o todos con blog.editar-todos.
     Fuera del panel /admin: lo ve cualquiera con blog.escribir (p. ej. un rol "blogger").
     Reutiliza la tabla y la búsqueda del panel (.panel-*, _panel.scss), que pasa a tarjetas en móvil. --}}
@extends('layouts.app', ['title' => 'Mis artículos'])

@section('content')
<div class="home-band detail-page">
    <div class="contenedor panel-content blog-mine">
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.blog') }}">Blog</a></li>
                <li aria-current="page">Mis artículos</li>
            </ol>
        </nav>

        <header class="panel-header">
            <h1 class="panel-title">{{ $all ? 'Artículos del blog' : 'Mis artículos' }}</h1>
            <p class="panel-lead">Escribe, edita o elimina {{ $all ? 'los artículos del blog' : 'tus artículos' }}. Se publican al instante.</p>
        </header>

        <form class="panel-search" action="{{ route('blog.mine') }}" method="GET" role="search">
            @if ($all)
                <input type="hidden" name="autor" value="todos">
            @endif
            <div class="field panel-search-field">
                <label for="entries-q" class="sr-only">Buscar por título</label>
                <div class="panel-search-control">
                    <span class="material-symbols-rounded" aria-hidden="true">search</span>
                    <input type="search" name="q" id="entries-q" value="{{ $search }}" placeholder="Título del artículo…" autocomplete="off">
                </div>
            </div>
            <button type="submit" class="button-outline">Buscar</button>
            <a href="{{ route('blog.create') }}" class="button-primary">
                <span class="material-symbols-rounded" aria-hidden="true">edit_note</span>
                Escribir artículo
            </a>
        </form>

        @if ($canEditAll)
            <x-filter-chips label="Autor" :items="[
                ['label' => 'Míos', 'url' => route('blog.mine', array_filter(['q' => $search])), 'active' => ! $all, 'count' => $counts['mios']],
                ['label' => 'Todos', 'url' => route('blog.mine', array_filter(['q' => $search, 'autor' => 'todos'])), 'active' => $all, 'count' => $counts['todos']],
            ]" />
        @endif

        @if ($entries->isEmpty())
            <div class="moderation-empty">
                <span class="material-symbols-rounded" aria-hidden="true">article</span>
                <p>
                    @if ($search !== '')
                        No hay artículos que coincidan con «{{ $search }}».
                    @else
                        {{ $all ? 'Todavía no hay artículos.' : 'Todavía no has escrito artículos.' }}
                        <a href="{{ route('blog.create') }}">Escribe el primero</a>.
                    @endif
                </p>
            </div>
        @else
            <div class="panel-table-wrap">
                <table class="panel-table">
                    <caption class="sr-only">{{ $all ? 'Artículos del blog' : 'Mis artículos' }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">Título</th>
                            <th scope="col">Etiquetas</th>
                            @if ($all)
                                <th scope="col">Autor</th>
                            @endif
                            <th scope="col">Publicado</th>
                            <th scope="col">Comentarios</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $entry)
                            <tr>
                                <td data-label="Título">
                                    <a class="panel-table-title" href="{{ route('public.entry', $entry->id) }}">{{ $entry->title }}</a>
                                </td>
                                <td data-label="Etiquetas">
                                    <span class="tag-chip-list">
                                        @foreach ($entry->tags as $tag)
                                            <span class="tag-chip tag-chip--static">{{ $tag->category_name }}</span>
                                        @endforeach
                                    </span>
                                </td>
                                @if ($all)
                                    <td data-label="Autor">{{ $entry->user?->username ?? 'Autor desconocido' }}</td>
                                @endif
                                <td data-label="Publicado">
                                    <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->locale('es')->translatedFormat('j M Y') }}</time>
                                </td>
                                <td data-label="Comentarios">{{ $entry->comments_count }}</td>
                                <td data-label="Acciones">
                                    <div class="panel-row-actions">
                                        <a href="{{ route('blog.edit', $entry->id) }}" class="button-outline button-small" aria-label="Editar {{ $entry->title }}">
                                            <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                            Editar
                                        </a>
                                        <form method="POST" action="{{ route('blog.destroy', $entry->id) }}"
                                            data-confirm data-confirm-title="¿Eliminar «{{ $entry->title }}»?"
                                            data-confirm-text="Se borran el artículo, su imagen y sus comentarios. No se puede deshacer."
                                            data-confirm-action="Eliminar" data-confirm-icon="delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button-outline button-small button-danger-outline" aria-label="Eliminar {{ $entry->title }}">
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

            <x-pagination :items="$entries" />
        @endif
    </div>
</div>

@include('partials.confirm-dialog')
@endsection
