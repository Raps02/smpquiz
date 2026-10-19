<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Handle an incoming request and attach essential HTTP security headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Mencegah sniffing MIME type oleh browser
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Mencegah web dibungkus dalam iframe di situs lain (Anti-Clickjacking)
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Mencegah kebocoran URL referrer sensitif
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Batasi akses sensor perangkat keras yang tidak diperlukan
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Proteksi dasar filter XSS browser legacy
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        return $response;
    }
}

