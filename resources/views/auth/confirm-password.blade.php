@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')

<x-form-card title="Confirma tu contraseña" lead="Esta es un área segura. Confirma tu contraseña para continuar.">
    <form method="POST" class="form-card-form" action="{{ route('password.confirm') }}" novalidate>
        @csrf
        <x-field name="password" label="Contraseña" type="password" required autofocus autocomplete="current-password" />

        <button type="submit" class="button-primary form-card-submit">Confirmar</button>
    </form>
</x-form-card>

@endsection
