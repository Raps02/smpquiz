<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang kata sandinya dibuat atau direset oleh admin wajib menggantinya
 * sebelum memakai fitur lain. Hanya halaman ganti kata sandi dan keluar yang dibiarkan.
 */
class EnsurePasswordChanged
{
    /** Rute yang tetap boleh diakses selama kata sandi belum diganti. */
    private const ALLOWED_ROUTES = [
        'settings.index',
        'settings.password.update',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->must_change_password || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        $message = 'Ganti kata sandi sementara dari admin sebelum melanjutkan.';

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return redirect()->route('settings.index', ['tab' => 'password'])->with('warning', $message);
    }
}
