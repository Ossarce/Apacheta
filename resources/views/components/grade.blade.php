@props(['grade' => null, 'convert' => true])

{{-- Píldora de grado con el color de su banda de dificultad (config/grades.php). Si el usuario eligió otro
     sistema para la disciplina (perfil), muestra el equivalente con "≈" y el original en el title.
     convert=false muestra siempre el original (p. ej. en el panel). Sin grado: píldora neutra. --}}
@if (! $grade)
    <span {{ $attributes->class(['grade-pill', 'is-none']) }}><span class="sr-only">Grado: </span>Sin grado</span>
@else
    @php
        $display = $convert ? $grade->displayFor(auth()->user()) : ['label' => $grade->name, 'converted' => false];
    @endphp
    <span {{ $attributes->class(['grade-pill', 'is-' . $grade->band()]) }}
        @if ($display['converted']) title="Original: {{ $grade->fullName() }}" @endif>
        <span class="sr-only">Grado </span>
        @if ($display['converted'])
            <span aria-hidden="true">≈ </span><span class="sr-only">aproximadamente </span>
        @endif
        {{ $display['label'] }}
        @if ($display['converted'])
            <span class="sr-only">(original {{ $grade->fullName() }})</span>
        @endif
        <span class="sr-only">, {{ Str::lower($grade->bandLabel()) }}</span>
    </span>
@endif
