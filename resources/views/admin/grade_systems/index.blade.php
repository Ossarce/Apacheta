{{-- Sistemas de graduación (Admin\GradeSystemController@index): búsqueda, activos/retirados y una fila por sistema.
     Tabla → tarjetas en móvil (data-label). Crear y editar usan el diálogo de catálogo. --}}
@extends('layouts.panel', ['title' => 'Sistemas de graduación'])

@section('panel')
<header class="panel-header">
    <h1 class="panel-title">Sistemas de graduación</h1>
    <p class="panel-lead">Las escalas con las que se gradúan boulders (V-scale, Fontainebleau…) y vías (YDS, Francés…). Retirar un sistema oculta sus grados de los formularios; lo ya graduado con ellos se sigue mostrando.</p>
</header>

<form class="panel-search" action="{{ route('admin.grade-systems.index') }}" method="GET" role="search">
    @if ($retired)
        <input type="hidden" name="estado" value="retirados">
    @endif
    <div class="field panel-search-field">
        <label for="systems-q" class="sr-only">Buscar sistema de graduación</label>
        <div class="panel-search-control">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            <input type="search" name="q" id="systems-q" value="{{ $search }}" placeholder="Nombre del sistema…" autocomplete="off">
        </div>
    </div>
    <button type="submit" class="button-outline">Buscar</button>
    <button type="button" class="button-primary" data-catalog-new>
        <span class="material-symbols-rounded" aria-hidden="true">add</span>
        Añadir sistema
    </button>
</form>

<x-filter-chips label="Estado" :items="[
    ['label' => 'Activos', 'url' => route('admin.grade-systems.index', array_filter(['q' => $search])), 'active' => ! $retired, 'count' => $counts['activos']],
    ['label' => 'Retirados', 'url' => route('admin.grade-systems.index', array_filter(['q' => $search, 'estado' => 'retirados'])), 'active' => $retired, 'count' => $counts['retirados']],
]" />

@if ($systems->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">straighten</span>
        <p>No hay sistemas {{ $retired ? 'retirados ' : '' }}que coincidan{{ $search !== '' ? " con «{$search}»" : '' }}.</p>
    </div>
@else
    <div class="panel-table-wrap">
        <table class="panel-table">
            <caption class="sr-only">Sistemas de graduación {{ $retired ? 'retirados' : 'activos' }}</caption>
            <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Disciplina</th>
                    <th scope="col">Grados</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($systems as $gradeSystem)
                    <tr>
                        <td data-label="Nombre">
                            <span class="panel-table-title">{{ $gradeSystem->name }}</span>
                            @if ($retired)
                                <span class="panel-table-sub">Retirado {{ $gradeSystem->deleted_at->locale('es')->diffForHumans() }}</span>
                            @endif
                        </td>
                        <td data-label="Disciplina">{{ $gradeSystem->disciplineLabel() }}</td>
                        <td data-label="Grados">
                            <a class="panel-table-title" href="{{ route('admin.grades.index', ['sistema' => $gradeSystem->id]) }}">{{ $gradeSystem->grades_count }}<span class="sr-only"> grados de {{ $gradeSystem->name }}</span></a>
                        </td>
                        <td data-label="Acciones">
                            <div class="panel-row-actions">
                                @if ($retired)
                                    <form method="POST" action="{{ route('admin.grade-systems.restore', $gradeSystem->id) }}">
                                        @csrf
                                        <button type="submit" class="button-outline button-small" aria-label="Restaurar {{ $gradeSystem->name }}">
                                            <span class="material-symbols-rounded" aria-hidden="true">restore_from_trash</span>
                                            Restaurar
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="button-outline button-small" data-catalog-edit
                                        data-catalog-url="{{ route('admin.grade-systems.update', $gradeSystem) }}"
                                        data-catalog-values="{{ json_encode(['name' => $gradeSystem->name, 'discipline' => $gradeSystem->discipline]) }}"
                                        aria-label="Editar {{ $gradeSystem->name }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                        Editar
                                    </button>
                                    <form method="POST" action="{{ route('admin.grade-systems.destroy', $gradeSystem) }}"
                                        data-confirm data-confirm-title="¿Retirar «{{ $gradeSystem->name }}»?"
                                        data-confirm-text="Sus grados ya no se podrán elegir al graduar; lo ya graduado con ellos se sigue mostrando. Puedes restaurarlo desde «Retirados»."
                                        data-confirm-action="Retirar" data-confirm-icon="archive">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button-outline button-small button-danger-outline" aria-label="Retirar {{ $gradeSystem->name }}">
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

    <x-pagination :items="$systems" />
@endif

<x-catalog-dialog :store-url="route('admin.grade-systems.store')" icon="straighten" :fields="['name', 'discipline']"
    title-new="Añadir sistema de graduación" title-edit="Editar sistema de graduación" submit-new="Añadir sistema" submit-edit="Guardar cambios">
    <x-field name="name" label="Nombre" maxlength="60" required autocomplete="off" placeholder="p. ej. UIAA" />
    <x-field name="discipline" label="Disciplina" as="select" required aria-describedby="system-discipline-hint">
        <option value="" disabled @selected(! old('discipline'))>Elige una disciplina</option>
        @foreach (App\Models\GradeSystem::DISCIPLINES as $key => $label)
            <option value="{{ $key }}" @selected(old('discipline') === $key)>{{ $label }}</option>
        @endforeach
    </x-field>
    <p class="report-dialog-note" id="system-discipline-hint">No se puede cambiar si alguno de sus grados ya está asignado.</p>
</x-catalog-dialog>
@endsection
