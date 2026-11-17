@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')

<x-form-card title="Confirma tu cuenta"
    lead="¡Gracias por registrarte! Antes de comenzar, verifica tu correo con el enlace que te acabamos de enviar. Si no te llegó, con gusto te enviamos otro."
    :status="session('status') === 'verification-link-sent' ? 'Te enviamos un nuevo enlace de verificación.' : null">
    {{-- A qué correo se envió: si está mal escrito, se nota aquí --}}
    <p class="form-card-lead">Lo enviamos a <strong>{{ auth()->user()->email }}</strong>. Revisa también tu carpeta de spam.</p>

    <form method="POST" class="form-card-form" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="button-primary form-card-submit">Reenviar correo</button>
    </form>

    {{-- Correo mal escrito: no hay cambio de correo; se sale y se vuelve a registrar --}}
    <x-slot:links>
        <form method="POST" action="{{ route('logout') }}" class="form-card-inline-form">
            @csrf
            <span>¿No es tu correo? <button type="submit" class="link-button">Cierra sesión</button> y regístrate de nuevo.</span>
        </form>
    </x-slot:links>
</x-form-card>

@endsection
