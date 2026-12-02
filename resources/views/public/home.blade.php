@extends('layouts.app')

@section('content')
{{-- Hero: la barra (header.inicio) flota encima hasta que se vuelve fija. Foto con dirección de arte:
     4:5 en móvil, 16:9 en tablet+ (recortes del original resources/images/originals/hero-original.jpg, fuera de public/). Decorativa: el mensaje va en el texto. --}}
<section class="home-hero" aria-labelledby="home-title">
    {{-- AVIF primero: ~40 % más liviano; WebP para los navegadores que no lo soportan --}}
    <picture class="home-hero-photo">
        <source media="(min-width: 768px)" type="image/avif"
            srcset="{{ asset('images/base/hero-1280.avif') }} 1280w, {{ asset('images/base/hero-1920.avif') }} 1920w" sizes="100vw">
        <source media="(min-width: 768px)" type="image/webp"
            srcset="{{ asset('images/base/hero-1280.webp') }} 1280w, {{ asset('images/base/hero-1920.webp') }} 1920w" sizes="100vw">
        <source type="image/avif"
            srcset="{{ asset('images/base/hero-m-800.avif') }} 800w, {{ asset('images/base/hero-m-1200.avif') }} 1200w" sizes="100vw">
        <img src="{{ asset('images/base/hero-m-800.webp') }}"
            srcset="{{ asset('images/base/hero-m-800.webp') }} 800w, {{ asset('images/base/hero-m-1200.webp') }} 1200w" sizes="100vw"
            width="800" height="1000" alt="" fetchpriority="high">
    </picture>
    <div class="contenedor home-hero-content">
        <h1 class="home-hero-title" id="home-title">Sectores de escalada, documentados por quienes los escalan</h1>
        <p class="home-hero-lead">Accesos, zonas, líneas y grados de sectores en Chile, mantenidos por la comunidad.</p>
        <div class="home-hero-actions">
            <a class="button-primary" href="{{ route('public.spots') }}">Explorar sectores</a>
            <a class="link-on-photo" href="{{ route('public.blog') }}">Lee beta y consejos en el blog</a>
        </div>
    </div>
</section>

{{-- Primero los sectores (lo que se decide), después el mapa: en móvil la primera card queda a una pantalla --}}
<section class="home-band home-latest">
    <div class="contenedor">
        <h2 class="band-title">Últimos sectores agregados</h2>
        @if ($spots->isEmpty())
            {{-- Sin sectores: nada de grilla vacía ni "Ver todos"; la invitación de abajo es el siguiente paso --}}
            <p class="band-lead">Todavía no hay sectores publicados. <a class="community-cta-link" href="#colabora"><span>Suma el primero</span></a></p>
        @else
        @include('public.spotslisting')
        <div class="band-actions band-actions--stack">
            <a href="{{route('public.spots')}}" class="button-outline">Ver todos los sectores</a>
            {{-- Verificado: directo al formulario; el resto: a la invitación (#colabora) con su siguiente paso --}}
            <a class="community-cta-link" href="{{ auth()->user()?->can('create', App\Models\Spot::class) ? route('spots.community.create') : '#colabora' }}">
                <span class="material-symbols-rounded" aria-hidden="true">add</span>
                <span>¿Falta un sector? Súmalo</span>
            </a>
        </div>
        @endif
    </div>
</section>

{{-- Sin sectores no hay nada que mostrar en el mapa --}}
@if ($clusterSpots->isNotEmpty())
<section class="home-band home-map">
    <div class="contenedor">
        <h2 class="band-title">Dónde escalar</h2>
        {{-- Catálogo chico = invitación, no confesión. Verificado → al formulario; el resto → a la banda #colabora --}}
        @php($spotCount = $clusterSpots->count())
        <p class="band-lead">
            Actualmente tenemos {{ $spotCount }} {{ $spotCount === 1 ? 'sector' : 'sectores' }}.
            <a class="band-lead-link" href="{{ auth()->user()?->can('create', App\Models\Spot::class) ? route('spots.community.create') : '#colabora' }}">Ayúdanos a sumar más</a>
        </p>
        <div class="map-card is-locked" data-map-lock>
            <div id="map"></div>
            <button type="button" class="map-unlock">
                <span class="map-unlock-pill">
                    <span class="material-symbols-rounded" aria-hidden="true">touch_app</span>
                    <span class="map-unlock-mouse">Haz clic para explorar el mapa</span>
                    <span class="map-unlock-touch">Toca para explorar el mapa</span>
                </span>
            </button>
            {{-- Sin conexión a los tiles: se avisa en vez de dejar un recuadro gris mudo --}}
            <p class="map-error" role="status" hidden>No se pudo cargar el mapa. Revisa tu conexión: la lista de sectores de arriba sigue disponible.</p>
            {{-- Móvil: aparece con el mapa expandido; lo vuelve a su alto y lo bloquea (lockMapUntilClick) --}}
            <button type="button" class="map-collapse">Reducir mapa</button>
        </div>
    </div>
</section>
@endif

@if ($entries->isNotEmpty())
<section class="home-band home-blog">
    <div class="contenedor">
        <h2 class="band-title">Beta y consejos</h2>
        @include('public.bloglisting')
        <div class="band-actions">
            <a href="{{ route('public.blog') }}" class="button-outline">Ir al blog</a>
        </div>
    </div>
</section>
@endif

{{-- Cierre de la portada: invitación a aportar --}}
@include('partials.invite-band', ['title' => '¿Conoces un sector que no está en el mapa?'])
{{-- Datos del mapa de sectores (los dibuja resources/js/map/home-map.js) --}}
<script type="application/json" id="home-map-data">@json($clusterSpots)</script>
@endsection
