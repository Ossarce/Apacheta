@extends('layouts.app')

@section('content')
<div class="home-band home-blog blog-page">
    <div class="contenedor">
        <h1 class="band-title">Más allá de las cumbres</h1>

        {{-- Escribir en el blog: permiso blog.escribir (EntryPolicy) --}}
        @can('create', App\Models\Entry::class)
            <div class="community-cta">
                <a class="button-primary" href="{{ route('blog.create') }}">
                    <span class="material-symbols-rounded" aria-hidden="true">edit_note</span>
                    Escribir artículo
                </a>
                <a class="button-outline" href="{{ route('blog.mine') }}">Mis artículos</a>
            </div>
        @endcan

        @if ($tags->isNotEmpty())
            {{-- Filtro por etiqueta: links normales (sin JS) que initBlogTags convierte en filtro sin recargar --}}
            <nav class="blog-tags" aria-label="Filtrar por etiqueta" data-blog-tags>
                <ul>
                    <li>
                        <a href="{{ route('public.blog') }}" @class(['blog-tag', 'is-active' => ! $activeTag])
                            @if (! $activeTag) aria-current="true" @endif>Todas</a>
                    </li>
                    @foreach ($tags as $tag)
                        <li>
                            <a href="{{ route('public.blog', ['etiqueta' => $tag->id]) }}"
                                @class(['blog-tag', 'is-active' => $activeTag?->id === $tag->id])
                                @if ($activeTag?->id === $tag->id) aria-current="true" @endif>
                                {{ $tag->category_name }}
                                <span class="blog-tag-count" aria-hidden="true">{{ $tag->entries_count }}</span>
                                <span class="sr-only">, {{ $tag->entries_count }} {{ $tag->entries_count === 1 ? 'artículo' : 'artículos' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <div class="blog-results-container" data-blog-results-container>
            <h2 class="sr-only">Artículos</h2>
            {{-- Conteo fuera del bloque que se reemplaza: así el lector de pantalla anuncia cada cambio.
                 tabindex -1: recibe el foco al paginar (el link clickeado desaparece) --}}
            <p class="blog-results" role="status" tabindex="-1" data-blog-count>{{ $status }}</p>
            <div data-blog-results>
                @include('public.blogresults')
            </div>
        </div>
    </div>
</div>

@endsection
