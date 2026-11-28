{{-- Comentarios (Admin\CommentController@index): todos los del sitio, con texto completo, autor, dónde se publicó,
     a qué responde, reportes pendientes y estado. Acciones: ver en contexto, enviar a la papelera, restaurar. --}}
@extends('layouts.panel', ['title' => 'Comentarios'])

@section('panel')
@php
    $statuses = App\Http\Controllers\Admin\CommentController::STATUSES;
    $types = App\Http\Controllers\Admin\CommentController::TYPES;
    $when = fn ($date) => $date
        ? '<time datetime="' . $date->toIso8601String() . '" title="' . e($date->locale('es')->translatedFormat('j \d\e F, Y H:i')) . '">' . e($date->locale('es')->diffForHumans()) . '</time>'
        : '';
    // Filtros actuales + el que cambia ('visibles' es el estado por defecto: no va en la URL)
    $query = fn (array $changes) => array_filter(array_merge(['estado' => $status, 'tipo' => $type, 'q' => $search], $changes),
        fn ($value) => filled($value) && $value !== 'visibles');
@endphp

<header class="panel-header">
    <h1 class="panel-title">Comentarios</h1>
    <p class="panel-lead">
        Todos los comentarios del sitio. Enviar uno a la papelera cierra sus reportes; se puede restaurar desde aquí
        o desde la <a href="{{ route('moderation.trash', ['tipo' => 'comment']) }}">papelera de moderación</a>.
    </p>
</header>

<form class="panel-search" action="{{ route('admin.comments.index') }}" method="GET" role="search">
    @foreach (['estado' => $status !== 'visibles' ? $status : null, 'tipo' => $type] as $name => $value)
        @if ($value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach
    <div class="field panel-search-field">
        <label for="comments-q" class="sr-only">Buscar por texto o autor</label>
        <div class="panel-search-control">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            <input type="search" name="q" id="comments-q" value="{{ $search }}" placeholder="Texto o nombre de usuario…" autocomplete="off">
        </div>
    </div>
    <button type="submit" class="button-outline">Buscar</button>
</form>

<div class="panel-filters">
    <nav class="blog-tags moderation-filters" aria-label="Filtrar por estado">
        <ul>
            @foreach ($statuses as $key => $label)
                <li>
                    <a href="{{ route('admin.comments.index', $query(['estado' => $key])) }}"
                        @class(['blog-tag', 'is-active' => $status === $key]) @if ($status === $key) aria-current="true" @endif>
                        {{ $label }}
                        <span class="blog-tag-count" aria-hidden="true">{{ $counts[$key] }}</span>
                        <span class="sr-only">, {{ $counts[$key] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    <nav class="blog-tags moderation-filters" aria-label="Filtrar por lugar">
        <ul>
            @foreach (['' => 'Todo el sitio'] + $types as $key => $label)
                @php $isActive = (string) $type === (string) $key; @endphp
                <li>
                    <a href="{{ route('admin.comments.index', $query(['tipo' => $key])) }}"
                        @class(['blog-tag', 'is-active' => $isActive]) @if ($isActive) aria-current="true" @endif>
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</div>

@if ($comments->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">forum</span>
        <p>No hay comentarios que coincidan con estos filtros.</p>
    </div>
@else
    <ol class="moderation-list">
        @foreach ($comments as $comment)
            @php
                $target = $comment->commentable;
                $targetName = $target ? ($target->name ?? $target->title) : null;
                $url = $comment->trashed() ? null : $comment->publicUrl();
            @endphp
            <li>
                <article class="moderation-card panel-comment" aria-labelledby="comment-{{ $comment->id }}-author">
                    <div class="moderation-card-head">
                        <p class="moderation-type">
                            {{ $comment->commentable_type === 'entry' ? 'Blog' : 'Sector' }}
                            @if ($targetName)
                                · {{ $targetName }}{{ method_exists($target, 'trashed') && $target->trashed() ? ' (en la papelera)' : '' }}
                            @endif
                        </p>
                        <p class="moderation-card-meta" id="comment-{{ $comment->id }}-author">
                            @if ($comment->user)
                                <a href="{{ route('admin.users.show', $comment->user) }}">{{ $comment->user->username }}</a>
                            @else
                                Usuario eliminado
                            @endif
                            · {!! $when($comment->created_at) !!}
                            @if ($comment->updated_at && $comment->created_at && $comment->updated_at->gt($comment->created_at->copy()->addMinute()))
                                · editado {!! $when($comment->updated_at) !!}
                            @endif
                        </p>
                    </div>

                    @if ($comment->parent)
                        <p class="moderation-card-meta">
                            <span class="material-symbols-rounded panel-inline-icon" aria-hidden="true">reply</span>
                            Responde a {{ $comment->parent->user?->username ?? 'un usuario eliminado' }}:
                            «{{ Str::limit($comment->parent->comment, 80) }}»{{ $comment->parent->trashed() ? ' (en la papelera)' : '' }}
                        </p>
                    @endif

                    <blockquote class="moderation-quote">
                        <p>{{ $comment->comment }}</p>
                    </blockquote>

                    @if ($comment->pending_reports_count || $comment->trashed())
                        <p class="moderation-card-meta">
                            @if ($comment->pending_reports_count)
                                <a class="moderation-flag" href="{{ route('moderation.reports') }}">
                                    {{ $comment->pending_reports_count }} {{ $comment->pending_reports_count === 1 ? 'reporte pendiente' : 'reportes pendientes' }}
                                </a>
                            @endif
                            @if ($comment->trashed())
                                En la papelera desde {!! $when($comment->deleted_at) !!}
                                @if ($comment->deletedBy)
                                    · lo envió <a href="{{ route('admin.users.show', $comment->deletedBy) }}">{{ $comment->deletedBy->username }}</a>
                                @endif
                            @endif
                        </p>
                    @endif

                    <div class="moderation-actions">
                        @if ($url)
                            <a class="button-outline button-small" href="{{ $url }}">
                                <span class="material-symbols-rounded" aria-hidden="true">link</span>
                                Ver en contexto
                            </a>
                        @endif
                        @if ($comment->trashed())
                            <form method="POST" action="{{ route('admin.comments.restore', $comment->id) }}">
                                @csrf
                                <button type="submit" class="button-outline button-small">
                                    <span class="material-symbols-rounded" aria-hidden="true">restore_from_trash</span>
                                    Restaurar
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.comments.trash', $comment) }}"
                                data-confirm data-confirm-title="¿Enviar el comentario a la papelera?"
                                data-confirm-text="Deja de verse en el sitio y se cierran sus reportes. Puedes restaurarlo después."
                                data-confirm-action="Enviar a la papelera">
                                @csrf
                                <button type="submit" class="button-outline button-small">
                                    <span class="material-symbols-rounded" aria-hidden="true">delete</span>
                                    Enviar a la papelera
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            </li>
        @endforeach
    </ol>

    <x-pagination :items="$comments" />
@endif
@endsection
