@extends('emails.layout')

@section('title', 'Nuevo mensaje de contacto')
@section('preheader', $contactData['name'] . ' · ' . $contactData['purpose'] . ': ' . Str::limit($contactData['message'], 80))

@section('content')
    <h1 style="margin: 0 0 16px; font-size: 24px; font-weight: 900; color: #262721;">Nuevo mensaje de contacto</h1>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size: 15px; line-height: 1.6;">
        <tr>
            <td style="padding: 10px 0; border-bottom: 1px solid #dcd6c8; width: 90px; font-weight: 700; color: #66675b; vertical-align: top;">Nombre</td>
            <td style="padding: 10px 0; border-bottom: 1px solid #dcd6c8;">{{ $contactData['name'] }}</td>
        </tr>
        <tr>
            <td style="padding: 10px 0; border-bottom: 1px solid #dcd6c8; font-weight: 700; color: #66675b; vertical-align: top;">Correo</td>
            <td style="padding: 10px 0; border-bottom: 1px solid #dcd6c8;"><a href="mailto:{{ $contactData['email'] }}" style="color: #4a6332;">{{ $contactData['email'] }}</a></td>
        </tr>
        <tr>
            <td style="padding: 10px 0; border-bottom: 1px solid #dcd6c8; font-weight: 700; color: #66675b; vertical-align: top;">Motivo</td>
            <td style="padding: 10px 0; border-bottom: 1px solid #dcd6c8;">{{ $contactData['purpose'] }}</td>
        </tr>
        <tr>
            <td style="padding: 10px 0; font-weight: 700; color: #66675b; vertical-align: top;">Mensaje</td>
            <td style="padding: 10px 0;">{!! nl2br(e($contactData['message'])) !!}</td>
        </tr>
    </table>
@endsection

@section('footer')
    <p style="margin: 0;">Enviado desde el formulario de contacto de Summit Horns. Puedes responder directamente al correo del remitente.</p>
@endsection
