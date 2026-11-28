@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')
@php
    $editing = $climb->exists;
    $noun = $isBoulder ? 'boulder' : 'vía';
    $zoneUrl = route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]);
    // A la izquierda, la portada de la zona (primera foto del topo o la foto antigua); si no tiene, un placeholder
    $zonePhoto = $zone->coverUrl() ?? 'placeholder';
@endphp

<x-form-card :photo="$zonePhoto" photo-position="center"
    :title="$editing ? 'Editar ' . $climb->name : 'Agregar ' . $noun"
    :lead="'Zona ' . $zone->name . ' · ' . $spot->name">
    <x-slot:breadcrumb>
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                <li><a href="{{ $zoneUrl }}">{{ $zone->name }}</a></li>
                <li aria-current="page">{{ $editing ? 'Editar ' . $noun : 'Agregar ' . $noun }}</li>
            </ol>
        </nav>
    </x-slot:breadcrumb>

    <form method="POST" class="form-card-form community-form" novalidate
        action="{{ $editing
            ? route('climbs.community.update', ['spot' => $spot->id, 'zone' => $zone->id, 'climb' => $climb->id])
            : route('climbs.community.store', ['spot' => $spot->id, 'zone' => $zone->id]) }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field name="climb.name" :label="'Nombre ' . ($isBoulder ? 'del boulder' : 'de la vía')" :value="$climb->name" required maxlength="120" />

        <div class="community-row">
            <x-field name="climb.line" label="N° de línea (opcional)" type="number" :value="$climb->line" min="1" max="999" inputmode="numeric" />
            <x-field name="climb.grade_id" label="Grado" as="select">
                <x-grade-options :discipline="$discipline" :selected="old('climb.grade_id', $climb->grade_id)" :current="$climb->getOriginal('grade_id')" />
            </x-field>
        </div>

        <div class="community-actions">
            <a class="button-outline" href="{{ $zoneUrl }}">Cancelar</a>
            <button type="submit" class="button-primary">{{ $editing ? 'Guardar cambios' : 'Agregar ' . $noun }}</button>
        </div>
    </form>
</x-form-card>
@endsection
