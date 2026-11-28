{{-- Papelera (ModerationController@trash): lo eliminado de un tipo ($type), con quién lo eliminó y "Restaurar".
     Comentarios: solo los que borró moderación (no los que su autor quitó). --}}
@extends('community.moderation.layout')

@section('moderation')
@php
    $when = fn ($date) => $date
        ? '<time datetime="' . $date->toIso8601String() . '" title="' . e($date->locale('es')->translatedFormat('j \d\e F, Y H:i')) . '">' . e($date->locale('es')->diffForHumans()) . '</time>'
        : '';
    $types = App\Http\Controllers\Community\ModerationController::TRASH_TYPES;
@endphp

<nav class="blog-tags moderation-filters" aria-label="Filtrar la papelera por tipo">
    <ul>
        @foreach ($types as $key => $label)
            <li>
                <a href="{{ route('moderation.trash', $key === 'spot' ? [] : ['tipo' => $key]) }}"
                    @class(['blog-tag', 'is-active' => $type === $key]) @if ($type === $key) aria-current="true" @endif>
                    {{ $label }}
                    <span class="blog-tag-count" aria-hidden="true">{{ $counts[$key] }}</span>
                    <span class="sr-only">, {{ $counts[$key] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>

@if ($items->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">delete_sweep</span>
        <p>No hay {{ Str::lower($types[$type]) }} en la papelera.</p>
    </div>
@else
    <ol class="moderation-list">
        @foreach ($items as $item)
            @php
                $remover = $type === 'comment' ? $item->deletedBy : ($deletedBy[$item->id] ?? null);
                // Sector al que pertenece (para el enlace al historial)
                $spot = match ($type) {
                    'spot' => $item,
                    'zone' => $item->spot,
                    'route', 'boulder' => $item->zone?->spot,
                    default => null,
                };
                $context = match ($type) {
                    'zone' => $item->spot ? 'Zona de ' . $item->spot->name . ($item->spot->trashed() ? ' (en la papelera)' : '') : null,
                    'route', 'boulder' => $item->zone
                        ? 'En ' . $item->zone->name . ($item->zone->trashed() ? ' (en la papelera)' : '') . ($item->zone->spot ? ' · ' . $item->zone->spot->name : '')
                        : null,
                    'comment' => 'De ' . ($item->user?->username ?? 'usuario eliminado') . ($item->commentable
                        ? ' en ' . ($item->commentable->name ?? $item->commentable->title) . (method_exists($item->commentable, 'trashed') && $item->commentable->trashed() ? ' (en la papelera)' : '')
                        : ''),
                    default => $item->region,
                };
            @endphp
            <li>
                <article class="moderation-card moderation-card--trash">
                    <div class="moderation-trash-body">
                        <h2 class="moderation-card-title">
                            @if ($type === 'comment')
                                «{{ Str::limit($item->comment, 120) }}»
                            @else
                                {{ $item->name }}
                            @endif
                        </h2>
                        @if ($context)
                            <p class="moderation-card-meta">{{ $context }}</p>
                        @endif
                        <p class="moderation-card-meta">
                            Eliminado {!! $when($item->deleted_at) !!}
                            @if ($remover)
                                por <a href="{{ route('profile.index', $remover->id) }}">{{ $remover->username }}</a>
                            @endif
                            @if ($spot)
                                · <a href="{{ route('spots.history', $spot->id) }}">Ver historial</a>
                            @endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('moderation.trash.restore', ['type' => $type, 'id' => $item->id]) }}">
                        @csrf
                        <button type="submit" class="button-outline button-small">
                            <span class="material-symbols-rounded" aria-hidden="true">restore_from_trash</span>
                            Restaurar
                        </button>
                    </form>
                </article>
            </li>
        @endforeach
    </ol>

    <x-pagination :items="$items" />
@endif
@endsection
