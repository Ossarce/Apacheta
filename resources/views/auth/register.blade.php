@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')

<x-form-card title="Únete a Summit Horns" lead="Suma y corrige sectores, guarda tus favoritos y comparte tu beta con otros escaladores.">
    <form method="POST" class="form-card-form" action="{{ route('register') }}" novalidate>
        @csrf
        <x-field name="username" label="Nombre de usuario" required autofocus autocomplete="username" maxlength="30"
            hint="Así te verán los demás (@usuario): 3 a 30 letras, números, - o _, sin espacios." />
        <x-field name="email" label="Correo" type="email" required autocomplete="email" />
        <x-field name="password" label="Contraseña" type="password" required autocomplete="new-password" hint="Mínimo 8 caracteres." />
        <x-field name="password_confirmation" label="Confirma tu contraseña" type="password" required autocomplete="new-password" />

        <button type="submit" class="button-primary form-card-submit">Crear cuenta</button>
    </form>

    <x-slot:links>
        <span>¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></span>
    </x-slot:links>
</x-form-card>

@endsection
