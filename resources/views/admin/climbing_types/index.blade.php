{{-- Tipos de escalada (Admin\ClimbingTypeController@index): búsqueda por nombre, activos/retirados y una fila por tipo.
     La tabla pasa a tarjetas apiladas en móvil (data-label en cada celda). Crear y editar usan un diálogo. --}}
@extends('layouts.panel', ['title' => 'Tipos de escalada'])

@section('panel')
<header class="panel-header">
    <h1 class="panel-title">Tipos de escalada</h1>
    <p class="panel-lead">Los tipos con los que se clasifican los sectores. Retirar un tipo lo quita de los formularios, pero los sectores que ya lo tienen lo siguen mostrando. Los tipos base no se pueden modificar.</p>
</header>

<form class="panel-search" action="{{ route('admin.climbing-types.index') }}" method="GET" role="search">
    @if ($retired)
        <input type="hidden" name="estado" value="retirados">
    @endif
    <div class="field panel-search-field">
        <label for="types-q" class="sr-only">Buscar tipo de escalada</label>
        <div class="panel-search-control">
            <span class="material-symbols-rounded" aria-hidden="true">search</span>
            <input type="search" name="q" id="types-q" value="{{ $search }}" placeholder="Nombre del tipo…" autocomplete="off">
        </div>
    </div>
    <button type="submit" class="button-outline">Buscar</button>
    <button type="button" class="button-primary" data-catalog-new>
        <span class="material-symbols-rounded" aria-hidden="true">add</span>
        Añadir tipo
    </button>
</form>

<x-filter-chips label="Estado" :items="[
    ['label' => 'Activos', 'url' => route('admin.climbing-types.index', array_filter(['q' => $search])), 'active' => ! $retired, 'count' => $counts['activos']],
    ['label' => 'Retirados', 'url' => route('admin.climbing-types.index', array_filter(['q' => $search, 'estado' => 'retirados'])), 'active' => $retired, 'count' => $counts['retirados']],
]" />

@if ($types->isEmpty())
    <div class="moderation-empty">
        <span class="material-symbols-rounded" aria-hidden="true">landscape</span>
        <p>No hay tipos {{ $retired ? 'retirados' : 'de escalada' }} que coincidan{{ $search !== '' ? " con «{$search}»" : '' }}.</p>
    </div>
@else
    <div class="panel-table-wrap">
        <table class="panel-table">
            <caption class="sr-only">Tipos de escalada {{ $retired ? 'retirados' : 'activos' }}</caption>
            <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">Sectores</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($types as $type)
                    @php $changeBlocker = $type->changeBlocker(); @endphp
                    <tr>
                        <td data-label="Nombre">
                            <span class="panel-table-title">{{ $type->name }}</span>
                            @if ($changeBlocker)
                                <span class="panel-table-sub">{{ $changeBlocker }}</span>
                            @elseif ($retired)
                                <span class="panel-table-sub">Retirado {{ $type->deleted_at->locale('es')->diffForHumans() }}</span>
                            @endif
                        </td>
                        <td data-label="Sectores">{{ $type->spots_count }}</td>
                        <td data-label="Acciones" @class(['is-empty' => $changeBlocker])>
                            <div class="panel-row-actions">
                                @if ($retired)
                                    <form method="POST" action="{{ route('admin.climbing-types.restore', $type->id) }}">
                                        @csrf
                                        <button type="submit" class="button-outline button-small" aria-label="Restaurar {{ $type->name }}">
                                            <span class="material-symbols-rounded" aria-hidden="true">restore_from_trash</span>
                                            Restaurar
                                        </button>
                                    </form>
                                @elseif (! $changeBlocker)
                                    <button type="button" class="button-outline button-small" data-catalog-edit
                                        data-catalog-url="{{ route('admin.climbing-types.update', $type) }}"
                                        data-catalog-values="{{ json_encode(['name' => $type->name]) }}"
                                        aria-label="Editar {{ $type->name }}">
                                        <span class="material-symbols-rounded" aria-hidden="true">edit</span>
                                        Editar
                                    </button>
                                    <form method="POST" action="{{ route('admin.climbing-types.destroy', $type) }}"
                                        data-confirm data-confirm-title="¿Retirar «{{ $type->name }}»?"
                                        data-confirm-text="{{ $type->spots_count ? "Ya no se podrá elegir al crear o editar sectores; los {$type->spots_count} que lo usan lo siguen mostrando." : 'Ya no se podrá elegir al crear o editar sectores.' }} Puedes restaurarlo desde «Retirados»."
                                        data-confirm-action="Retirar" data-confirm-icon="archive">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button-outline button-small button-danger-outline" aria-label="Retirar {{ $type->name }}">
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

    <x-pagination :items="$types" />
@endif

<x-catalog-dialog :store-url="route('admin.climbing-types.store')" icon="landscape"
    title-new="Añadir tipo de escalada" title-edit="Editar tipo de escalada" submit-new="Añadir tipo" submit-edit="Guardar cambios">
    <x-field name="name" label="Nombre" maxlength="60" required autocomplete="off" />
</x-catalog-dialog>
@endsection
