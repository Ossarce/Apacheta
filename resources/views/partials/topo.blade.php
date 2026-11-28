{{-- Topo de una zona: la foto limpia y, encima, las líneas de cada vía/boulder como SVG (App\Support\TopoPath).
     Se renderiza en el servidor: funciona sin JS y cada línea enlaza a su fila de la tabla (#via-{id}).
     Recibe $topo (con lines.climbable.grade), $zone y, opcionales, $eager (la primera foto: sin lazy) y $canEditTopo (botón "Editar líneas"; las fotos
     en sí se gestionan en «Editar zona» → Fotos del topo). --}}
@php
    $w = $topo->width;
    $h = $topo->height;
    $drawn = $topo->lines
        ->map(fn ($line) => ['line' => $line, 'climb' => $line->climbable, 'geo' => App\Support\TopoPath::geometry($line->points ?? [], $w, $h, $line->label)])
        ->filter(fn ($item) => $item['geo'] !== null);
@endphp

<figure class="topo" id="topo-{{ $topo->id }}" data-topo style="--topo-ratio: {{ round($w / max($h, 1), 4) }}">
    {{-- La foto es un <img> con srcset (versión liviana en el teléfono) y las líneas, un SVG encima con el mismo
         viewBox: como foto y SVG tienen la misma proporción, las coordenadas calzan a cualquier ancho --}}
    <div class="topo-frame" style="aspect-ratio: {{ $w }} / {{ $h }}">
    <img class="topo-photo" src="{{ $topo->smallImageUrl() ?? $topo->imageUrl() }}" srcset="{{ $topo->srcset() }}"
        sizes="(max-width: 1024px) 95vw, 960px" width="{{ $w }}" height="{{ $h }}" decoding="async"
        @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif
        alt="Foto de la pared de {{ $zone->name }}{{ $topo->caption ? ' (' . $topo->caption . ')' : '' }}">
    <svg class="topo-svg topo-overlay" viewBox="0 0 {{ $w }} {{ $h }}" role="group"
        aria-label="Líneas del topo: {{ $drawn->count() }} {{ $drawn->count() === 1 ? 'línea' : 'líneas' }}">

        {{-- Líneas --}}
        @foreach ($drawn as ['line' => $line, 'climb' => $climb, 'geo' => $geo])
            @php
                $band = $climb->grade?->band() ?? 'none';
                $u = $geo['unit'];
                [$ex, $ey] = $geo['end'];
                [$sx, $sy] = $geo['start'];
                $gradeText = $climb->grade ? $climb->grade->displayFor(auth()->user())['label'] : 'sin grado';
            @endphp
            <a class="topo-line is-{{ $band }}" href="#via-{{ $climb->id }}" data-climb-id="{{ $climb->id }}"
                aria-label="{{ $climb->line ? $climb->line . '. ' : '' }}{{ $climb->name }}, {{ $gradeText }}">
                <path class="topo-hit" d="{{ $geo['full'] }}" />
                @if ($geo['visible'])
                    <path class="topo-casing" d="{{ $geo['visible'] }}" />
                    <path class="topo-stroke" d="{{ $geo['visible'] }}" />
                @endif
                @if ($geo['hidden'])
                    <path class="topo-casing is-hidden" d="{{ $geo['hidden'] }}" />
                    <path class="topo-stroke is-hidden" d="{{ $geo['hidden'] }}" />
                @endif

                {{-- Marcas de inicio --}}
                @if ($line->startMarker() === 'foot')
                    <circle class="topo-marker is-filled" cx="{{ $sx }}" cy="{{ $sy }}" r="{{ 0.55 * $u }}" />
                @elseif ($line->startMarker() === 'sit')
                    <text class="topo-marker-text" x="{{ $sx - 1.6 * $u }}" y="{{ $sy }}" font-size="{{ 1.6 * $u }}">S</text>
                @endif

                {{-- Marcas de final: reunión (XX) o top (barra) --}}
                @if ($line->endMarker() === 'anchor')
                    @foreach ([-0.75, 0.75] as $dx)
                        @php $cx = $ex + $dx * $u; $r = 0.6 * $u; @endphp
                        <path class="topo-marker" d="M{{ $cx - $r }} {{ $ey - $r }}L{{ $cx + $r }} {{ $ey + $r }}M{{ $cx + $r }} {{ $ey - $r }}L{{ $cx - $r }} {{ $ey + $r }}" />
                    @endforeach
                @elseif ($line->endMarker() === 'top')
                    <path class="topo-marker" d="M{{ $ex - 1.2 * $u }} {{ $ey }}L{{ $ex + 1.2 * $u }} {{ $ey }}" />
                @endif
            </a>
        @endforeach

        {{-- Números encima de todas las líneas (que una línea no tape el número de otra) --}}
        @foreach ($drawn as ['climb' => $climb, 'geo' => $geo])
            @php [$lx, $ly] = $geo['label']; $u = $geo['unit']; @endphp
            <a class="topo-label is-{{ $climb->grade?->band() ?? 'none' }}" href="#via-{{ $climb->id }}" data-climb-id="{{ $climb->id }}"
                tabindex="-1" aria-hidden="true">
                <circle cx="{{ $lx }}" cy="{{ $ly }}" r="{{ 1.3 * $u }}" />
                <text x="{{ $lx }}" y="{{ $ly }}" font-size="{{ ($climb->line >= 100 ? 1.2 : 1.5) * $u }}">{{ $climb->line ?? '·' }}</text>
            </a>
        @endforeach
    </svg>
    </div>

    @if ($topo->caption || ($canEditTopo ?? false))
        <figcaption class="topo-head">
            <span class="topo-caption">{{ $topo->caption }}</span>
            @if ($canEditTopo ?? false)
                <span class="topo-head-actions">
                    <a class="button-outline button-small" href="{{ route('topos.community.edit', ['spot' => $zone->spot_id, 'zone' => $zone->id, 'topo' => $topo->id]) }}">
                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                        Editar líneas<span class="sr-only"> del topo{{ $topo->caption ? ' ' . $topo->caption : '' }}</span>
                    </a>
                </span>
            @endif
        </figcaption>
    @endif
</figure>
