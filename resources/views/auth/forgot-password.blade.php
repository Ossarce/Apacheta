@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')

<x-form-card title="¿Olvidaste tu contraseña?" lead="Escribe tu correo y te enviaremos un enlace para restablecerla.">
    <form method="POST" class="form-card-form" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-field name="email" label="Correo" type="email" required autofocus autocomplete="email" value="{{ request('email') }}" />

        <button type="submit" class="button-primary form-card-submit">Enviar enlace</button>
    </form>

    <x-slot:links>
        <span>¿La recordaste? <a href="{{ route('login') }}">Inicia sesión</a></span>
        <a href="{{ route('register') }}">Crea una cuenta</a>
    </x-slot:links>
</x-form-card>

@endsection
