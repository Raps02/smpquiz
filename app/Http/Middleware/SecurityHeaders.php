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

        // Cegah browser & reverse-proxy (hosting) menyimpan cache halaman dinamis / sesi login
        // sehingga klik tombol Kembali (Back button / bfcache) setelah keluar tidak me-restore sesi.
        $contentType = (string) $response->headers->get('Content-Type', '');
        $isStaticMedia = str_starts_with($contentType, 'image/')
            || str_starts_with($contentType, 'audio/')
            || str_starts_with($contentType, 'video/')
            || str_starts_with($contentType, 'font/');

        if (! $isStaticMedia && ! $response->headers->has('Content-Disposition')) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
