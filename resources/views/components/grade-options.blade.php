@props(['discipline', 'selected' => null, 'current' => null])

{{-- <option>s del select de grado: "Sin grado / proyecto" y los grados asignables de la disciplina agrupados por
     sistema (ordenados por dificultad). $current: grado que ya tiene la vía/boulder; si está retirado se incluye
     marcado para no perderlo al guardar. $selected: valor elegido (old() o el actual). --}}
@php
    $groups = App\Models\Grade::optionsFor($discipline, $current ? (int) $current : null);
    $selected = $selected === null || $selected === '' ? null : (int) $selected;
@endphp
<option value="" @selected($selected === null)>Sin grado / proyecto</option>
@foreach ($groups as $systemName => $grades)
    <optgroup label="{{ $systemName }}">
        @foreach ($grades as $grade)
            <option value="{{ $grade->id }}" @selected($selected === $grade->id)>
                {{ $grade->name }}{{ $grade->trashed() || $grade->system->trashed() ? ' (retirado)' : '' }}
            </option>
        @endforeach
    </optgroup>
@endforeach
