{{-- Grados (Admin\GradeController@index): búsqueda, filtros por estado, disciplina y sistema, una fila por grado
     con sus equivalencias en los otros sistemas de la disciplina. Tabla → tarjetas en móvil (data-label).
     Crear y editar usan el diálogo de catálogo. --}}
@extends('layouts.panel', ['title' => 'Grados'])

@section('panel')
@php
    // Filtros actuales; $url() los combina con un cambio para armar los enlaces de los chips
    $query = array_filter([
        'q' => $search,
        'estado' => $retired ? 'retirados' : null,
        'disciplina' => $discipline,
        'sistema' => $system?->id,
    ]);
    $url = fn (array $changes) => route('admin.grades.index', array_filter(array_merge($query, $changes)));
    $systemsByDiscipline = $activeSystems->groupBy('discipline');
@endphp

<header class="panel-header">
    <h1 class="panel-title">Grados</h1>
    <p class="panel-lead">Todos los grados, agrupados por sistema de graduación. La <strong>dificultad</strong> es una escala común por disciplina: ordena las listas, permite filtrar por rango y convierte entre sistemas (grados equivalentes comparten valor). Retirar un grado lo quita de los formularios, pero las vías y boulders que lo tienen lo siguen mostrando.</p>
</header>

<form class="panel-search" action="{{ route('admin.grades.index') }}" method="GET" role="search">
    @foreach (array_diff_key($query, ['q' => true]) as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <div class="field panel-search-field">
        <label for="grades-q" class="sr-only">Buscar grado</label>
        <div class="panel-search-control">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            <input type="search" name="q" id="grades-q" value="{{ $search }}" placeholder="Grado (p. ej. 6a, V4)…" autocomplete="off">
        </div>
    </div>
    <button type="submit" class="button-outline">Buscar</button>
    <button type="button" class="button-primary" data-catalog-new
        data-catalog-values="{{ json_encode(['grade_system_id' => $system && ! $system->trashed() ? $system->id : '']) }}">
        <span class="material-symbols-rounded" aria-hidden="true">add</span>
        Añadir grado
    </button>
</form>

<div class="panel-filters">
    <x-filter-chips show-label label="Estado" :items="[
        ['label' => 'Activos', 'url' => $url(['estado' => null]), 'active' => ! $retired, 'count' => $statusCounts['activos']],
        ['label' => 'Retirados', 'url' => $url(['estado' => 'retirados']), 'active' => $retired, 'count' => $statusCounts['retirados']],
    ]" />

    <x-filter-chips show-label label="Disciplina" :items="collect(['' => 'Todas'] + App\Models\GradeSystem::DISCIPLINES)->map(fn ($label, $key) => [
        'label' => $label,
        'url' => $url(['disciplina' => $key ?: null, 'sistema' => null]),
        'active' => (string) $discipline === (string) $key,
        'count' => $key === '' ? $disciplineCounts->sum() : $disciplineCounts[$key],
    ])->values()->all()" />

    <x-filter-chips show-label label="Sistema de graduación" :items="collect([[
        'label' => 'Todos',
        'url' => $url(['sistema' => null]),
        'active' => ! $system,
    ]])->merge($chipSystems->map(fn ($s) => [
        'label' => $s->name . ($s->trashed() ? ' (retirado)' : ''),
        'url' => $url(['sistema' => $s->id]),
        'active' => $system?->id === $s->id,
        'count' => $perSystem[$s->id] ?? 0,
    ]))->all()" />
</div>

@if ($grades->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">signal_cellular_alt</span>
        <p>No hay grados {{ $retired ? 'retirados ' : '' }}que coincidan{{ $search !== '' ? " con «{$search}»" : '' }}.</p>
    </div>
@else
    <div class="panel-table-wrap">
        <table class="panel-table">
            <caption class="sr-only">Grados {{ $retired ? 'retirados' : 'activos' }}</caption>
            <thead>
                <tr>
                    <th scope="col">Grado</th>
                    <th scope="col">Sistema</th>
                    <th scope="col">Dificultad</th>
                    <th scope="col">Equivalencias</th>
                    <th scope="col">En uso</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($grades as $grade)
                    @php
                        $siblings = ($systemsByDiscipline[$grade->system->discipline] ?? collect())->where('id', '!=', $grade->grade_system_id);
                        $used = $grade->usageCount();
                    @endphp
                    <tr>
                        <td data-label="Grado">
                            <x-grade :grade="$grade" :convert="false" />
                            @if ($retired)
                                <span class="panel-table-sub">Retirado {{ $grade->deleted_at->locale('es')->diffForHumans() }}</span>
                            @endif
                        </td>
                        <td data-label="Sistema">
                            <span class="panel-table-title">{{ $grade->system->name }}</span>
                            <span class="panel-table-sub">{{ $grade->system->disciplineLabel() }}{{ $grade->system->trashed() ? ' · sistema retirado' : '' }}</span>
                        </td>
                        <td data-label="Dificultad">{{ $grade->difficulty }}</td>
                        <td data-label="Equivalencias">
                            @forelse ($siblings as $sibling)
                                @php $equivalent = $grade->equivalentIn($sibling); @endphp
                                @if ($equivalent)
                                    <span class="panel-table-sub">≈ {{ $equivalent->name }} <span class="sr-only">en</span>({{ $sibling->name }})</span>
                                @endif
                            @empty
                                <span class="panel-table-sub">—</span>
                            @endforelse
                        </td>
                        <td data-label="En uso">{{ $used ? App\Models\Grade::climbCountText($used, $grade->system->discipline) : '—' }}</td>
                        <td data-label="Acciones">
                            <div class="panel-row-actions">
                                @if ($retired)
                                    <form method="POST" action="{{ route('admin.grades.restore', $grade->id) }}">
                                        @csrf
                                        <button type="submit" class="button-outline button-small" aria-label="Restaurar {{ $grade->fullName() }}">
                                            <span class="material-symbols-rounded" aria-hidden="true">restore_from_trash</span>
                                            Restaurar
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="button-outline button-small" data-catalog-edit
                                        data-catalog-url="{{ route('admin.grades.update', $grade) }}"
                                        data-catalog-values="{{ json_encode(['grade_system_id' => $grade->grade_system_id, 'name' => $grade->name, 'difficulty' => $grade->difficulty]) }}"
                                        aria-label="Editar {{ $grade->fullName() }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                        Editar
                                    </button>
                                    <form method="POST" action="{{ route('admin.grades.destroy', $grade) }}"
                                        data-confirm data-confirm-title="¿Retirar «{{ $grade->fullName() }}»?"
                                        data-confirm-text="Ya no se podrá elegir al graduar.{{ $used ? ' Se seguirá mostrando en las ' . App\Models\Grade::climbCountText($used, $grade->system->discipline) . ' que lo usan.' : '' }} Puedes restaurarlo desde «Retirados»."
                                        data-confirm-action="Retirar" data-confirm-icon="archive">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button-outline button-small button-danger-outline" aria-label="Retirar {{ $grade->fullName() }}">
                                            <span class="material-symbols-rounded" aria-hidden="true">archive</span>
                                            Retirar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-pagination :items="$grades" />
@endif

<x-catalog-dialog :store-url="route('admin.grades.store')" icon="signal_cellular_alt" :fields="['grade_system_id', 'name', 'difficulty']"
    title-new="Añadir grado" title-edit="Editar grado" submit-new="Añadir grado" submit-edit="Guardar cambios">
    <x-field name="grade_system_id" label="Sistema de graduación" as="select" required>
        <option value="" disabled @selected(! old('grade_system_id'))>Elige un sistema</option>
        @foreach ($systemsByDiscipline as $key => $group)
            <optgroup label="{{ App\Models\GradeSystem::DISCIPLINES[$key] ?? $key }}">
                @foreach ($group as $option)
                    <option value="{{ $option->id }}" @selected((int) old('grade_system_id') === $option->id)>{{ $option->name }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </x-field>
    <x-field name="name" label="Grado" maxlength="20" required autocomplete="off" placeholder="p. ej. 6a+" />
    <x-field name="difficulty" label="Dificultad" type="number" min="0" max="65535" required inputmode="numeric" aria-describedby="grade-difficulty-hint" />
    <p class="report-dialog-note" id="grade-difficulty-hint">
        Escala común de la disciplina en pasos de 10: los grados equivalentes comparten valor
        (boulder: V3 = 6A = 50 · vía: 5.10a = 6a = 110). Para un grado intermedio usa un valor entre sus vecinos.
    </p>
</x-catalog-dialog>
@endsection
