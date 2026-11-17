@extends('layouts.app')

@section('content')
@php
    $author = $entry->user;
    $avatar = $author?->profile?->avatar
        ? Storage::disk('s3')->url('summithorns/summithorns/images/profiles/avatars/' . $author->profile->avatar)
        : asset('images/base/avatar-default.png');
@endphp

<div class="home-band detail-page">
    <article class="contenedor article">
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.blog') }}">Blog</a></li>
                <li aria-current="page">{{ $entry->title }}</li>
            </ol>
        </nav>

        <header class="article-header">
            @if ($entry->tags->isNotEmpty())
                <ul class="article-tags" aria-label="Etiquetas">
                    @foreach ($entry->tags as $tag)
                        <li><a href="{{ route('public.blog', ['etiqueta' => $tag->id]) }}">{{ $tag->category_name }}</a></li>
                    @endforeach
                </ul>
            @endif

            <h1 class="article-title">{{ $entry->title }}</h1>

            <div class="article-byline">
                <img class="comment-avatar" src="{{ $avatar }}" alt="" loading="lazy">
                <p>
                    @if ($author)
                        <a href="{{ route('profile.index', $author->id) }}">{{ $author->username }}</a>
                    @else
                        <span>Usuario eliminado</span>
                    @endif
                    <span class="article-meta">
                        <time datetime="{{ $entry->created_at->format('Y-m-d') }}">{{ $entry->created_at->locale('es')->translatedFormat('j \d\e F, Y') }}</time>
                        · <span class="material-symbols-rounded" aria-hidden="true">schedule</span>{{ $readingMinutes }} min de lectura
                    </span>
                </p>
            </div>
        </header>

        @php $cover = App\Support\ImageUploader::cover(App\Support\ImageUploader::BLOG, $entry->image); @endphp
        <img class="detail-photo article-photo" src="{{ $cover['src'] }}" srcset="{{ $cover['srcset'] }}"
            sizes="(max-width: 1024px) 95vw, 800px" width="1600" height="1200" alt="" fetchpriority="high">{{-- decorativa: el título va en el h1 --}}

        <div class="prose article-body">
            {!! $entry->description !!}
        </div>

        <footer class="detail-footer article-footer">
            <a href="{{ route('public.blog') }}" class="button-outline button-small">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
                Volver al blog
            </a>
            {{-- Autor (blog.escribir) o blog.editar-todos: editar y eliminar (EntryPolicy); el resto puede reportar --}}
            @include('community.partials.edit-actions', [
                'canEdit' => auth()->user()?->can('update', $entry),
                'editUrl' => route('blog.edit', $entry->id),
                'editLabel' => 'Editar artículo',
                'canDelete' => auth()->user()?->can('delete', $entry),
                'deleteUrl' => route('blog.destroy', $entry->id),
                'deleteLabel' => 'Eliminar artículo',
                'deleteMessage' => 'Se borran el artículo, su imagen y sus comentarios. No se puede deshacer.',
                'reportType' => 'entry',
                'reportId' => $entry->id,
                'reportSubject' => 'Entrada: ' . $entry->title,
            ])
        </footer>
    </article>
</div>

@if ($related->isNotEmpty())
    <section class="home-band home-blog" aria-labelledby="related-title">
        <div class="contenedor">
            <h2 class="band-title" id="related-title">Sigue leyendo</h2>
            @include('public.bloglisting', ['entries' => $related])
        </div>
    </section>
@endif
@endsection
