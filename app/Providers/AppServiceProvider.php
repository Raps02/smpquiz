<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        \Illuminate\Support\Facades\Mail::extend('brevo', fn (array $config) => new \App\Mail\BrevoApiTransport($config['key'] ?? null));

        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Definisi Rate Limiter untuk mitigasi DDoS, Brute Force & Abuse
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('game-join', function (Request $request) {
            return Limit::perMinute(15)->by($request->ip());
        });

        RateLimiter::for('ai-generate', function (Request $request) {
            return Limit::perMinute(6)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('import-excel', function (Request $request) {
            return Limit::perMinute(6)->by($request->user()?->id ?: $request->ip());
        });

        // Intip layar murid: heartbeat (~15/menit) + frame (~75/menit) hanya untuk murid yang diintip.
        RateLimiter::for('peek', function (Request $request) {
            $key = session('participant_id') ? 'peek_participant_'.session('participant_id') : $request->ip();

            // Intip layar: murid yang diintip mengirim hingga ±5 frame/detik (+ cek status tiap 4 detik).
            return Limit::perMinute(420)->by($key);
        });

        RateLimiter::for('game-actions', function (Request $request) {
            $key = session('participant_id') ? 'participant_'.session('participant_id') : $request->ip();

            return Limit::perMinute(60)->by($key);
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
}
