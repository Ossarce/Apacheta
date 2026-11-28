@props([
    'title',
    'lead' => null,
    'status' => session('status'),
    'photo' => 'images/base/login_image.webp',
    'photoPosition' => '35% center',
    'headingLevel' => 1, // 2 cuando la tarjeta va dentro de una página que ya tiene su h1 (p. ej. Nosotros)
])

{{-- Tarjeta de formulario: auth, contacto y edición comunitaria (estilos en scss/layout/_form-card.scss).
     Foto decorativa a la izquierda en desktop. photo admite: ruta local (asset), URL absoluta (p. ej. R2),
     "placeholder" (recuadro con ícono, para cuando no hay foto) o false (sin foto: tarjeta ancha de una columna).
     Ojo: null no sirve para "sin foto", porque un prop null toma el valor por defecto (la foto del login).
     Slot opcional "breadcrumb" arriba de la tarjeta. Muestra arriba del formulario el aviso de
     session('status') y el error general (clave 'auth'). --}}
@php
    $photoUrl = match (true) {
        ! $photo, $photo === 'placeholder' => null,
        str_starts_with($photo, 'http') => $photo,
        default => asset($photo),
    };
@endphp
<div class="form-band">
    <div class="contenedor">
        @isset($breadcrumb)
            <div @class(['form-card-breadcrumb', 'form-card-breadcrumb--plain' => ! $photo])>{{ $breadcrumb }}</div>
        @endisset
        <div @class(['form-card', 'form-card--plain' => ! $photo])>
            @if ($photo === 'placeholder')
                <div class="form-card-photo form-card-photo--placeholder" aria-hidden="true">
                    <span class="material-symbols-rounded">landscape</span>
                </div>
            @elseif ($photoUrl)
                <img class="form-card-photo" src="{{ $photoUrl }}" alt="" style="object-position: {{ $photoPosition }}">
            @endif
            <div class="form-card-body">
                <h{{ $headingLevel }} class="form-card-title" id="form-card-title">{{ $title }}</h{{ $headingLevel }}>
                @if ($lead)
                    <p class="form-card-lead">{{ $lead }}</p>
                @endif

                @if ($status)
                    <x-form-alert type="success" class="form-card-alert">{{ $status }}</x-form-alert>
                @endif
                @error('auth')
                    <x-form-alert type="error" class="form-card-alert">{{ $message }}</x-form-alert>
                @enderror

                {{ $slot }}

                @isset($links)
                    <div class="form-card-links">{{ $links }}</div>
                @endisset
            </div>
        </div>
    </div>
</div>
