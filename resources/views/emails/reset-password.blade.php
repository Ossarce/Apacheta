@extends('emails.layout')

@section('title', 'Restablece tu contraseña')
@section('preheader', 'Elige una contraseña nueva. El enlace vence en ' . $expiresMinutes . ' minutos.')

@section('content')
    @php $resetUrl = route('password.reset', $token) . '?email=' . urlencode($email); @endphp

    <h1 style="margin: 0 0 16px; font-size: 24px; font-weight: 900; color: #262721;">Restablece tu contraseña</h1>

    <p style="margin: 0 0 8px; font-size: 15px; line-height: 1.6;">Recibimos una solicitud para cambiar la contraseña de tu cuenta. Haz clic en el botón para elegir una nueva:</p>

    @include('emails.partials.button', ['url' => $resetUrl, 'label' => 'Restablecer contraseña'])

    <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6;">El enlace vence en {{ $expiresMinutes }} minutos y sirve una sola vez. Si venció, pide otro desde «¿Olvidaste tu contraseña?».</p>

    <p style="margin: 0; font-size: 13px; line-height: 1.6; color: #66675b;">Si el botón no funciona, copia y pega este enlace en tu navegador:<br>
    <a href="{{ $resetUrl }}" style="color: #4a6332; word-break: break-all;">{{ $resetUrl }}</a></p>
@endsection

@section('footer')
    <p style="margin: 0;">Si no solicitaste un cambio de contraseña, ignora este correo; tu contraseña actual sigue siendo válida.</p>
@endsection
