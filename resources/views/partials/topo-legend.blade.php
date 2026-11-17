{{-- Leyenda del topo: qué banda de dificultad es cada color de línea (tokens --topo-* en base/_theme).
     Recibe $bands: claves presentes (easy, medium, hard, elite, none). Las líneas usan otra rampa que las píldoras
     de grado (las verdes no se leen sobre roca y vegetación), así que sin esta leyenda el color no se entiende. --}}
@php
    $labels = config('grades.band_labels') + ['none' => 'Sin grado'];
    $bands = collect(array_keys($labels))->filter(fn ($band) => in_array($band, $bands, true));
@endphp
@if ($bands->isNotEmpty())
    <div class="topo-legend">
        <p class="topo-legend-title" id="topo-legend-{{ $id ?? 'zone' }}">Color de línea según dificultad:</p>
        <ul class="topo-legend-list" aria-labelledby="topo-legend-{{ $id ?? 'zone' }}">
            @foreach ($bands as $band)
                <li class="topo-legend-item is-{{ $band }}">
                    <svg class="topo-legend-swatch" viewBox="0 0 32 10" aria-hidden="true" focusable="false">
                        <path class="topo-casing" d="M3 5H29" />
                        <path class="topo-stroke" d="M3 5H29" />
                    </svg>
                    {{ $labels[$band] }}
                </li>
            @endforeach
        </ul>
    </div>
@endif
