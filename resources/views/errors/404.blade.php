@extends('layouts.app')

@php $title = 'Página no encontrada'; @endphp

@section('content')
{{-- Foto a pantalla con velo (como .cta-band de la portada); texto siempre claro. Estilos en scss/layout/_errors.scss --}}
<div class="error-page">
    <div class="contenedor">
        <div class="error-content">
            <p class="error-code">Error 404</p>
            <h1>Te saliste de la ruta</h1>
            <p class="error-lead">La página que buscas no existe o cambió de lugar. Hasta los mejores escaladores se desvían a veces.</p>

            {{-- Buscador de sectores: usa el mismo parámetro q que el filtro de /spots --}}
            <form class="error-search" action="{{ route('public.spots') }}" method="GET" role="search">
                <label for="error-search-q" class="sr-only">Buscar un sector</label>
                <div class="error-search-control">
                    <span class="material-symbols-rounded" aria-hidden="true">search</span>
                    <input type="search" id="error-search-q" name="q" placeholder="Busca un sector…" autocomplete="off">
                </div>
                <button type="submit" class="button-primary">Buscar</button>
            </form>

            <nav class="error-actions" aria-label="Volver a encaminarte">
                <a href="{{ route('public.home') }}" class="error-link">Volver al inicio</a>
                <a href="{{ route('public.spots') }}" class="error-link">Explorar sectores</a>
                <a href="{{ route('public.blog') }}" class="error-link">Ir al blog</a>
            </nav>
        </div>
    </div>
</div>
@endsection
