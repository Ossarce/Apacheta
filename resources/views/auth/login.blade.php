@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')

<x-form-card title="Inicia sesión" lead="Qué bueno verte de nuevo por la roca.">
    <form method="POST" class="form-card-form" action="{{ route('login') }}" novalidate>
        @csrf
        <x-field name="email" label="Correo" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Contraseña" type="password" required autocomplete="current-password" />
        {{-- En el teléfono, en la roca, conviene no tener que volver a entrar (LoginRequest lee "remember") --}}
        <label class="check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Recordarme en este dispositivo</span>
        </label>

        <button type="submit" class="button-primary form-card-submit">Iniciar sesión</button>
    </form>

    <x-slot:links>
        <span>¿Nuevo aquí? <a href="{{ route('register') }}">Crea una cuenta</a></span>
        <a id="forgot-password-link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
    </x-slot:links>
</x-form-card>

@endsection

@push('scripts')
    {{-- Lleva el correo al formulario de restablecimiento si ya es válido en el login --}}
    <script>
        document.getElementById('forgot-password-link').addEventListener('click', function () {
            const email = document.getElementById('email');
            if (email.value && email.checkValidity()) {
                this.href = this.href.split('?')[0] + '?email=' + encodeURIComponent(email.value);
            }
        });
    </script>
@endpush
