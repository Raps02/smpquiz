<?php

// app/Http/Controllers/AuthController.php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // --- PROSES REGISTRASI ---
    // app/Http/Controllers/RegisterController.php atau AuthController.php

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Simpan guru baru
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'guru',
        ]);

        // Otomatis login akun yang baru dibuat
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(['logged_out_guard', 'left_game_guard', 'left_room_code']);

        try {
            $user->notify(new AppNotification(
                title: 'Selamat Datang di Portal Kuis!',
                message: 'Akun pengajar Anda berhasil dibuat. Selamat menggunakan sistem kuis interaktif SMP Islam Parung.',
                type: 'success',
                icon: 'sparkles'
            ));
        } catch (\Throwable $e) {
            // Abaikan jika tabel notifikasi belum di-migrate
        }

        return redirect()->route('dashboard')->with('success', 'Akun pengajar berhasil dibuat. Selamat datang di Portal Kuis!');
    }

    // --- PROSES LOGIN ---
    public function login(Request $request)
    {
        // 1. Validasi form
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan masuk. Akun ditangguhkan sementara. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');

        // 2. Percobaan Autentikasi
        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);

            // Mencegah kerentanan Session Fixation
            $request->session()->regenerate();
            $request->session()->forget(['logged_out_guard', 'left_game_guard', 'left_room_code']);

            return redirect()->intended('dashboard');
        }

        RateLimiter::hit($throttleKey, 60);

        // 3. Jika gagal, kembalikan dengan pesan error
        return back()->withErrors([
            'email' => 'Email atau kata sandi salah.',
        ])->onlyInput('email');
    }

    // --- PROSES LOGOUT ---
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        Auth::guard('web')->logout();

        if ($user instanceof User) {
            try {
                $user->setRememberToken(null);
                $user->save();

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->delete();
                }
            } catch (\Throwable $e) {
                // Abaikan jika gagal membersihkan sesi DB
            }
        }

        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken(); // Hapus token CSRF lama
        $request->session()->put('logged_out_guard', true);

        $response = redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.')
            ->withCookie(Cookie::forget(Auth::guard('web')->getRecallerName()));

        $response->headers->set('Cache-Control', 'private, no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        $response->headers->set('Clear-Site-Data', '"cache"');

        return $response;
    }
}
