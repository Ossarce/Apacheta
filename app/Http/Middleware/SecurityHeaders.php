<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad en cada respuesta de la app. Van aquí y no en nginx para que valgan en cualquier hosting:
 * en DOM Cloud la configuración de nginx la maneja el panel (en el VPS también las pone deploy/server-setup.sh).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Nadie puede meter el sitio en un iframe ajeno (clickjacking)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        // El navegador no adivina el tipo de un archivo: un .txt subido no se ejecuta como script
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        // A otros sitios solo llega el dominio de origen, nunca la ruta (puede llevar tokens o búsquedas)
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);

        // Solo por HTTPS: un año forzando HTTPS. Sin includeSubDomains: domcloud.dev es un dominio compartido
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000', false);
        }

        // PHP anuncia su versión exacta (X-Powered-By): le ahorra trabajo a quien busca versiones vulnerables
        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
