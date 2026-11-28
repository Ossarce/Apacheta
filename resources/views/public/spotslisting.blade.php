<div class="contenedor-spots">
    @foreach ($spots as $spot)
    {{-- Toda la card lleva al sector: el link del nombre se estira sobre la card (::after, como las cards del blog).
         El corazón queda por encima (z-index) y es su propio botón. --}}
    <article class="spot">
        <picture class="mini-pic">
            @php $cover = App\Support\ImageUploader::cover(App\Support\ImageUploader::SPOTS, $spot->image); @endphp
            <img loading="{{ ($eagerFirst ?? false) && $loop->first ? 'eager' : 'lazy' }}" src="{{ $cover['src'] }}" srcset="{{ $cover['srcset'] }}" sizes="(max-width: 768px) 95vw, 400px" alt="" width="800" height="600">{{-- decorativa: el nombre va en el h3 de la card. En /spots la primera es la imagen grande del primer pantallazo en móvil: sin lazy --}}
        </picture>
        <div class="contenido-spot">
            <div class="favorite-name-container">
                <h3><a class="spot-link" href="{{ route('public.spot', $spot) }}">{{ $spot->name }}</a></h3>
                {{-- Toggle de favorito (mismo patrón que el detalle): el JS de likes delega en .like-icon y sincroniza aria-pressed --}}
                @php($isFavorite = in_array($spot->id, $userFavorites))
                <button type="button" @class(['like-icon', 'liked' => $isFavorite]) data-spot-id="{{ $spot->id }}"
                    aria-pressed="{{ $isFavorite ? 'true' : 'false' }}" aria-label="Guardar {{ $spot->name }} en favoritos"></button>
            </div>
            {{-- Lo que se decide antes de salir: dónde queda, qué tipo de escalada, qué grados y cuántas líneas.
                 Los grados van en el sistema preferido del usuario (Spot::gradeRangesFor). --}}
            <div class="spot-data">
                @if ($region = $spot->shortRegion())
                    <p class="spot-region">
                        <span class="material-symbols-rounded" aria-hidden="true">location_on</span>
                        {{ $region }}
                    </p>
                @endif
                <p>{{ collect([$spot->climbingType?->name, ...array_values($gradeRanges[$spot->id] ?? []), $spot->linesSummary()])->filter()->join(' · ') }}</p>
            </div>
            {{-- Texto plano: la descripción es HTML de Quill y Str::limit podía cortar etiquetas. Se normalizan los
                 espacios (incluido U+00A0 de Quill) y se corta en un límite de palabra, no a mitad de una. --}}
            <p class="short-description">{{ Str::limit(strip_tags(preg_replace('/[\s\x{00A0}]+/u', ' ', $spot->description ?? '')), 150, '…', preserveWords: true) }}</p>
            {{-- Lo comunitario se ve: último cambio del historial (o el alta), con fecha relativa y quién --}}
            @if ($edit = $lastEdits[$spot->id] ?? null)
                <p class="spot-edit">
                    {{ $edit['verb'] }} <time datetime="{{ $edit['at']->toIso8601String() }}" title="{{ $edit['at']->locale('es')->translatedFormat('j M Y, H:i') }}">{{ $edit['at']->locale('es')->diffForHumans() }}</time>@if ($edit['user'])
                        por <a class="spot-edit-user" href="{{ route('profile.index', $edit['user']->id) }}">{{ $edit['user']->username }}</a>@endif
                </p>
            @endif
            @if ($spot->bus || $spot->car || $spot->bike)
                {{-- Etiqueta visible junto al ícono: el title no existe en pantallas táctiles --}}
                <ul class="guide-icons" aria-label="Cómo llegar">
                    @if ($spot->bus)
                        <li><span class="material-symbols-rounded" aria-hidden="true">directions_bus</span>Bus</li>
                    @endif
                    @if ($spot->car)
                        <li><span class="material-symbols-rounded" aria-hidden="true">directions_car</span>Auto</li>
                    @endif
                    @if ($spot->bike)
                        <li><span class="material-symbols-rounded" aria-hidden="true">directions_bike</span>Bici</li>
                    @endif
                </ul>
            @endif
            <span class="spot-cta" aria-hidden="true">Ver sector</span>
        </div>
    </article>
    @endforeach
</div>
