@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@include('community.partials.rich-text-assets')
@include('partials.leaflet-assets')

@section('content')
@php
    $editing = $spot->exists;
    $imageUrl = $editing ? App\Support\ImageUploader::cover(App\Support\ImageUploader::SPOTS, $spot->image)['src'] : null;
    $lat = old('spot.latitude', $spot->latitude);
    $lng = old('spot.longitude', $spot->longitude);
@endphp

{{-- Sin foto a la izquierda: la del sector ya se ve en el campo "Foto del sector" --}}
<x-form-card :photo="false"
    :title="$editing ? 'Editar ' . $spot->name : 'Agregar sector'"
    :lead="$editing
        ? 'Los cambios se publican al instante y quedan en el historial del sector.'
        : 'Suma un sector que no esté en el mapa. Después podrás agregar sus zonas y vías.'">
    <x-slot:breadcrumb>
        <nav class="breadcrumb" aria-label="Ruta">
            <ol>
                <li><a href="{{ route('public.spots') }}">Sectores</a></li>
                @if ($editing)
                    <li><a href="{{ route('public.spot', $spot->id) }}">{{ $spot->name }}</a></li>
                    <li aria-current="page">Editar</li>
                @else
                    <li aria-current="page">Agregar sector</li>
                @endif
            </ol>
        </nav>
    </x-slot:breadcrumb>

    <form method="POST" class="form-card-form community-form" enctype="multipart/form-data" novalidate
        action="{{ $editing ? route('spots.community.update', $spot->id) : route('spots.community.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field name="spot.name" label="Nombre del sector" :value="$spot->name" required maxlength="120" />

        <x-field name="spot.climbing_type_id" label="Tipo de escalada" as="select" required>
            <option value="" disabled @selected(! old('spot.climbing_type_id', $spot->climbing_type_id))>Elige una opción</option>
            @foreach ($climbingTypes as $type)
                <option value="{{ $type->id }}" @selected((int) old('spot.climbing_type_id', $spot->climbing_type_id) === $type->id)>{{ $type->name }}{{ $type->trashed() ? ' (retirado)' : '' }}</option>
            @endforeach
        </x-field>

        @include('community.partials.image-field', [
            'name' => 'spot.image',
            'label' => 'Foto del sector',
            'current' => $imageUrl,
            'required' => ! $editing,
        ])

        @include('community.partials.rich-text-field', [
            'name' => 'spot.description',
            'label' => 'Descripción',
            'value' => $spot->description,
            'hint' => 'Cómo es el sector, la roca, la mejor época, el acceso a pie y cualquier beta útil.',
        ])

        {{-- Ubicación: clic o arrastre del marcador; la región se completa sola (MapTiler) y se puede corregir --}}
        <fieldset class="community-fieldset" data-location-picker data-maptiler-key="{{ config('services.maptiler.key') }}">
            <legend>Ubicación</legend>
            <div class="field">
                <label for="spot-address">Buscar un lugar</label>
                <div class="spots-search-control">
                    <span class="material-symbols-rounded" aria-hidden="true">search</span>
                    <input type="search" id="spot-address" placeholder="Ej.: Cajón del Maipo" autocomplete="off" data-location-search>
                </div>
            </div>
            <div class="location-map" data-location-map aria-label="Mapa: haz clic para ubicar el sector"></div>
            <p class="field-hint">Haz clic en el mapa o arrastra el marcador hasta el acceso al sector.</p>
            <input type="hidden" name="spot[latitude]" value="{{ $lat }}" data-location-lat>
            <input type="hidden" name="spot[longitude]" value="{{ $lng }}" data-location-lng>
            @if ($errors->has('spot.latitude') || $errors->has('spot.longitude'))
                <p class="field-error">
                    <span class="material-symbols-rounded" aria-hidden="true">error</span>
                    Marca la ubicación del sector en el mapa.
                </p>
            @endif
            <x-field name="spot.region" label="Región" :value="$spot->region" required maxlength="120" data-location-region />
        </fieldset>

        <fieldset class="check-group">
            <legend>¿Cómo se llega?</legend>
            @foreach (['bus' => 'Transporte público', 'car' => 'Auto', 'bike' => 'Bicicleta'] as $field => $label)
                <label class="check">
                    <input type="checkbox" name="spot[{{ $field }}]" value="1" @checked(old("spot.$field", $spot->$field))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </fieldset>

        <div class="community-actions">
            <a class="button-outline" href="{{ $editing ? route('public.spot', $spot->id) : route('public.spots') }}">Cancelar</a>
            <button type="submit" class="button-primary">{{ $editing ? 'Guardar cambios' : 'Agregar sector' }}</button>
        </div>
    </form>
</x-form-card>
@endsection
