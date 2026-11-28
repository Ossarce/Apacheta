{{-- Pie de edición comunitaria: última edición del sector (cualquier parte: zonas, vías), o su alta si es
     anterior al historial, + enlace al historial --}}
<p class="last-edit">
    <span class="material-symbols-rounded" aria-hidden="true">history</span>
    @if ($lastActivity)
        Última edición por
        @if ($lastActivity->user)
            <a href="{{ route('profile.index', $lastActivity->user->id) }}">{{ $lastActivity->user->username }}</a>
        @else
            un usuario eliminado
        @endif
        <time datetime="{{ $lastActivity->created_at->toIso8601String() }}">{{ $lastActivity->created_at->locale('es')->diffForHumans() }}</time>
        ·
    @elseif ($spot->created_at)
        {{-- Sector anterior al historial: el alta, como en las cards --}}
        Agregado
        <time datetime="{{ $spot->created_at->toIso8601String() }}">{{ $spot->created_at->locale('es')->diffForHumans() }}</time>
        @if ($spot->user)
            por <a href="{{ route('profile.index', $spot->user->id) }}">{{ $spot->user->username }}</a>
        @endif
        ·
    @endif
    <a href="{{ route('spots.history', $spot->id) }}">Ver historial</a>
</p>
