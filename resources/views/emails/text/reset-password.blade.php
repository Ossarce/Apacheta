Restablece tu contraseña de Summit Horns

Recibimos una solicitud para cambiar la contraseña de tu cuenta. Abre este enlace para elegir una nueva:

{!! route('password.reset', $token) . '?email=' . urlencode($email) !!}

El enlace vence en {{ $expiresMinutes }} minutos y sirve una sola vez. Si venció, pide otro desde «¿Olvidaste tu contraseña?».

Si no solicitaste un cambio de contraseña, ignora este correo; tu contraseña actual sigue siendo válida.

--
Summit Horns · Guía comunitaria de escalada
{!! url('/') !!}
