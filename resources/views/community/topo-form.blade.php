@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')
@php
    $zoneUrl = route('public.zone', ['spot' => $spot->id, 'zone' => $zone->id]);
@endphp

<x-form-card :photo="false" title="Agregar foto de topo"
    :lead="'Sube una foto limpia de la pared, sin líneas ni números: las líneas de cada ' . ($spot->isBoulder() ? 'boulder' : 'vía') . ' se dibujan encima en el paso siguiente.'">
    <x-slot:breadcrumb>
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                <li><a href="{{ $zoneUrl }}">{{ $zone->name }}</a></li>
                <li aria-current="page">Agregar foto de topo</li>
            </ol>
        </nav>
    </x-slot:breadcrumb>

    <form method="POST" class="form-card-form community-form" enctype="multipart/form-data" novalidate data-submit-once
        action="{{ route('topos.community.store', ['spot' => $spot->id, 'zone' => $zone->id]) }}">
        @csrf

        @include('community.partials.image-field', [
            'name' => 'topo.image',
            'maxMb' => 10,
            'label' => 'Foto de la pared',
            'current' => null,
            'required' => true,
            'hint' => 'PNG, JPG o WEBP, máx. 10 MB y al menos 1000 px de ancho. No se recorta: sube la pared completa, de frente y con buena luz.',
        ])

        <x-field name="topo.caption" label="Descripción (opcional)" :value="$topo->caption" maxlength="120"
            hint="Útil si la zona tiene varias fotos: «Pared izquierda», «Bloque grande»…" />

        <div class="community-actions">
            <a class="button-outline" href="{{ $zoneUrl }}">Cancelar</a>
            <button type="submit" class="button-primary" data-busy-text="Subiendo foto…">Subir y dibujar líneas</button>
        </div>
    </form>
</x-form-card>
@endsection
