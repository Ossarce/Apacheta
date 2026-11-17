<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    {{-- Solo claro: sin esto, algunos clientes en modo oscuro invierten los colores (y el botón ocre) a su manera --}}
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title', 'Summit Horns')</title>
</head>
{{-- Paleta clara del sitio (base/_theme.scss): piedra cálida, texto carbón, CTA ocre.
     Los clientes de correo solo respetan CSS inline y tablas: nada de @vite ni clases.
     Contraste AA: los links van en musgo #4a6332 (el color de link del sitio), no en ocre (2.8:1 sobre crema);
     "Horns" en ocre oscuro #9a6418 (4:1, texto grande). Cada correo tiene además su versión de texto plano. --}}
<body style="margin: 0; padding: 0; background-color: #e9e5dc; font-family: 'Lato', 'Segoe UI', Helvetica, Arial, sans-serif; color: #262721;">
    {{-- Preheader: la línea que la bandeja muestra junto al asunto (oculta en el cuerpo) --}}
    <div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">@yield('preheader')&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #e9e5dc;">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px;">

                    {{-- Cabecera de marca --}}
                    <tr>
                        <td style="padding: 8px 8px 20px;">
                            <span style="font-size: 22px; font-weight: 900; letter-spacing: 0.5px; color: #262721;">Summit&nbsp;<span style="color: #9a6418;">Horns</span></span>
                        </td>
                    </tr>

                    {{-- Tarjeta de contenido --}}
                    <tr>
                        <td style="background-color: #faf8f3; border: 1px solid #dcd6c8; border-radius: 12px; padding: 32px;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Pie --}}
                    <tr>
                        <td style="padding: 20px 8px; font-size: 12px; line-height: 1.6; color: #66675b;">
                            @yield('footer')
                            <p style="margin: 8px 0 0;">Summit Horns — Guía comunitaria de escalada · <a href="{{ url('/') }}" style="color: #4a6332;">{{ preg_replace('#^https?://#', '', url('/')) }}</a></p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
