@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')

<x-form-card title="Restablece tu contraseña" lead="Elige una contraseña nueva para tu cuenta.">
    <form method="POST" class="form-card-form" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        {{-- Visible (solo lectura): se ve qué cuenta se restablece y su error tiene dónde mostrarse --}}
        <x-field name="email" label="Correo" type="email" :value="$request->email" readonly autocomplete="username" />

        <x-field name="password" label="Contraseña nueva" type="password" required autofocus autocomplete="new-password" hint="Mínimo 8 caracteres." />
        <x-field name="password_confirmation" label="Confirma tu contraseña" type="password" required autocomplete="new-password" />

        <button type="submit" class="button-primary form-card-submit">Cambiar contraseña</button>
    </form>
</x-form-card>

@endsection
