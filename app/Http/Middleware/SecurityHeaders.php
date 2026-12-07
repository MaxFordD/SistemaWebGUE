<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Cabeceras de seguridad para todas las respuestas de Laravel.
 * Se ponen aquí (y no solo en .htaccess) porque en producción la raíz web es
 * ~/public_html, cuyo .htaccess no es el del repositorio.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $headers = $response->headers;
        // Evita que otro sitio muestre el nuestro dentro de un iframe (clickjacking)
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Evita que el navegador "adivine" el tipo de un archivo subido y lo ejecute
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // La cámara solo para este sitio (escaneo QR de asistencia); micrófono y ubicación, nadie
        $headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        // HSTS solo sobre HTTPS: el navegador recordará usar siempre https durante 1 año
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
