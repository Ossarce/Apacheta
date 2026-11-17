@extends('emails.layout')

@section('title', 'Verifica tu cuenta')
@section('preheader', 'Confirma tu correo para sumar y corregir sectores. El enlace vence en ' . $expiresMinutes . ' minutos.')

@section('content')
    <h1 style="margin: 0 0 16px; font-size: 24px; font-weight: 900; color: #262721;">Verifica tu cuenta</h1>

    <p style="margin: 0 0 8px; font-size: 15px; line-height: 1.6;">Gracias por registrarte en Summit Horns. Confirma tu correo para poder sumar y corregir sectores.</p>

    @include('emails.partials.button', ['url' => $verificationUrl, 'label' => 'Verificar cuenta'])

    <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6;">El enlace vence en {{ $expiresMinutes }} minutos. Si venció, inicia sesión y pide otro desde la página de verificación.</p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #66675b;">Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
    <a href="{{ $verificationUrl }}" style="color: #4a6332; word-break: break-all;">{{ $verificationUrl }}</a></p>
@endsection

@section('footer')
    <p style="margin: 0;">Si no creaste esta cuenta, puedes ignorar este mensaje.</p>
@endsection
