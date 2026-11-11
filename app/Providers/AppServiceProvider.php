<?php

namespace App\Providers;

use App\Mail\BrevoApiTransport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Transport email "brevo": kirim lewat API HTTPS Brevo (lihat App\Mail\BrevoApiTransport).
        Mail::extend('brevo', fn (array $config) => new BrevoApiTransport($config['key'] ?? null));

        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Definisi Rate Limiter untuk mitigasi DDoS, Brute Force & Abuse
        RateLimiter::for('login', function (Request $request) {
            // Per email + IP: guru-guru satu sekolah berbagi IP publik yang sama.
            return [
                Limit::perMinute(5)->by('login:'.strtolower((string) $request->input('email')).'|'.$request->ip()),
                Limit::perMinute(60)->by('login:ip:'.$request->ip()),
            ];
        });

        // Satu lab komputer sekolah keluar ke internet lewat SATU IP publik (NAT), jadi batas per-IP
        // membuat murid lain kena 429 saat memasukkan PIN bersamaan. Batas utama kini per browser
        // (ID sesi), ditambah batas per-IP yang longgar sebagai pengaman dari banjir request.
        RateLimiter::for('game-join', function (Request $request) {
            return [
                Limit::perMinute(20)->by('join:s:'.self::browserKey($request)),
                Limit::perMinute(600)->by('join:ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('ai-generate', function (Request $request) {
            return Limit::perMinute(6)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('import-excel', function (Request $request) {
            return Limit::perMinute(6)->by($request->user()?->id ?: $request->ip());
        });

        // Intip layar murid: heartbeat (~15/menit) + frame (~75/menit) hanya untuk murid yang diintip.
        RateLimiter::for('peek', function (Request $request) {
            $key = session('participant_id') ? 'peek_participant_'.session('participant_id') : 'peek_s_'.self::browserKey($request);

            // Intip layar: murid yang diintip mengirim hingga ±5 frame/detik (+ cek status tiap 4 detik).
            return Limit::perMinute(420)->by($key);
        });

        RateLimiter::for('game-actions', function (Request $request) {
            $key = session('participant_id') ? 'participant_'.session('participant_id') : 'browser_'.self::browserKey($request);

            return [
                Limit::perMinute(60)->by($key),
                Limit::perMinute(1500)->by('actions:ip:'.$request->ip()),
            ];
        });

        // Heartbeat online/offline murid (±8 detik sekali + sinyal keluar halaman).
        RateLimiter::for('presence', function (Request $request) {
            $key = session('participant_id') ? 'presence_p_'.session('participant_id') : 'presence_s_'.self::browserKey($request);

            return Limit::perMinute(40)->by($key);
        });

        View::composer('*', function ($view) {
            $currentUser = Auth::user();

            if (! $view->offsetExists('user') && $currentUser) {
                $view->with('user', $currentUser);
            }
            if (! $view->offsetExists('authUser') && $currentUser) {
                $view->with('authUser', $currentUser);
            }
        });
    }

    /**
     * Kunci per browser untuk rate limiter (ID sesi; jatuh ke IP bila sesi belum ada).
     */
    private static function browserKey(Request $request): string
    {
        try {
            if ($request->hasSession()) {
                return $request->session()->getId();
            }
        } catch (\Throwable $e) {
        }

        return (string) $request->ip();
    }
}
