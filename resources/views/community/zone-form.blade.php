@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@include('community.partials.rich-text-assets')

@section('content')
@php
    $editing = $zone->exists;
    $topos ??= collect();
@endphp

{{-- Sin foto a la izquierda: al crear, la foto se elige en el formulario; al editar, las fotos tienen su sección --}}
<x-form-card :photo="false"
    :title="$editing ? 'Editar ' . $zone->name : 'Agregar zona'"
    :lead="$editing ? 'Los cambios se publican al instante y quedan en el historial del sector.' : 'Una zona es un muro o grupo de bloques dentro de ' . $spot->name . '. Su foto será la base del topo: después dibujas las líneas encima.'">
    <x-slot:breadcrumb>
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                @if ($editing)
                    <li><a href="{{ route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]) }}">{{ $zone->name }}</a></li>
                    <li aria-current="page">Editar</li>
                @else
                    <li aria-current="page">Agregar zona</li>
                @endif
            </ol>
        </nav>
    </x-slot:breadcrumb>

    @if ($editing)
        <div class="zone-form-section">
            <h2 class="zone-form-section-title" id="datos">Datos de la zona</h2>
            <p class="topo-photos-lead">Nombre y detalles que se muestran en la página de la zona.</p>
        </div>
    @endif

    <form method="POST" class="form-card-form community-form" enctype="multipart/form-data" novalidate data-submit-once
        action="{{ $editing ? route('zones.community.update', ['spot' => $spot->id, 'zone' => $zone->id]) : route('zones.community.store', $spot->id) }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field name="zone.name" label="Nombre de la zona" :value="$zone->name" required maxlength="120" />

        {{-- Al crear, la foto es la primera del topo (sin recorte). Al editar, las fotos van en su sección --}}
        @unless ($editing)
            @include('community.partials.image-field', [
                'name' => 'zone.image',
                'maxMb' => 10,
                'label' => 'Foto de la pared (será el topo)',
                'current' => null,
                'required' => true,
                'hint' => 'Una foto limpia, sin líneas ni números, de frente y con buena luz. PNG, JPG o WEBP, máx. 10 MB y al menos 1000 px de ancho. No se recorta.',
            ])
        @endunless

        @include('community.partials.rich-text-field', [
            'name' => 'zone.details',
            'label' => 'Detalles (opcional)',
            'value' => $zone->details,
            'hint' => 'Orientación, sombra, aproximación desde el estacionamiento, protecciones…',
        ])

        <div class="community-actions">
            <a class="button-outline" href="{{ $editing ? route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]) : route('public.spot', $spot->id) }}">Cancelar</a>
            <button type="submit" class="button-primary" data-busy-text="{{ $editing ? 'Guardando…' : 'Subiendo foto…' }}">
                {{ $editing ? 'Guardar datos' : 'Crear zona y dibujar vías' }}
            </button>
        </div>
    </form>

    @if ($editing)
        @include('community.partials.topo-photos', ['spot' => $spot, 'zone' => $zone, 'topos' => $topos])
    @endif
</x-form-card>
@endsection
