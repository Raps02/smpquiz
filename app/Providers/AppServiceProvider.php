<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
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
        View::composer('*', function ($view) {
            if (Auth::check()) {
                $currentUser = Auth::user();
            } else {
                try {
                    $currentUser = User::where('role', 'guru')->first() ?? User::first();
                } catch (\Throwable $e) {
                    $currentUser = null;
                }
            }

            if (! $view->offsetExists('user') && $currentUser) {
                $view->with('user', $currentUser);
            }
            if (! $view->offsetExists('authUser') && $currentUser) {
                $view->with('authUser', $currentUser);
            }
        });
    }
}
