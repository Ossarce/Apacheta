{{-- Botón ocre estilo button-primary, a prueba de clientes de correo (tabla + inline CSS).
     Uso: @include('emails.partials.button', ['url' => ..., 'label' => ...]) --}}
<table role="presentation" cellpadding="0" cellspacing="0" style="margin: 24px 0;">
    <tr>
        <td align="center" style="background-color: #c98a2b; border-radius: 999px;">
            <a href="{{ $url }}" style="display: inline-block; padding: 12px 32px; font-size: 16px; font-weight: 700; color: #262721; text-decoration: none; border-radius: 999px;">{{ $label }}</a>
        </td>
    </tr>
</table>
