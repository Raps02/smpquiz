<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AkunGuruDibuat;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Lupa kata sandi & buat kata sandi (akun baru) lewat tautan di email guru.
 */
class PasswordResetController extends Controller
{
    /** Pesan sama untuk email terdaftar maupun tidak, agar daftar email guru tidak bisa ditebak. */
    private const SENT_MESSAGE = 'Jika email tersebut terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim. Periksa kotak masuk atau folder Spam.';

    public function showForgot(): View
    {
        return view('loginpage.lupa-sandi');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        try {
            Password::broker('users')->sendResetLink(['email' => strtolower(trim($request->input('email')))]);
        } catch (\Throwable $e) {
            // Gagal kirim (mis. layanan email bermasalah): catat untuk admin, tampilkan pesan umum.
            Log::error('Gagal mengirim email atur ulang kata sandi', ['error' => $e->getMessage()]);

            return back()->withInput()->withErrors(['email' => 'Email belum bisa dikirim saat ini. Coba lagi nanti atau hubungi admin sekolah.']);
        }

        return back()->with('status', self::SENT_MESSAGE);
    }

    public function showReset(Request $request, string $token): View
    {
        return view('loginpage.atur-sandi', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'isNewAccount' => $request->boolean('akun'),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        // Tautan akun baru memakai broker "invites" (berlaku 7 hari), lupa sandi memakai "users" (60 menit).
        $broker = $request->boolean('akun') ? 'invites' : 'users';

        $status = Password::broker($broker)->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                    // Kata sandi dibuat sendiri oleh pemilik akun: tidak perlu diganti lagi saat masuk.
                    'must_change_password' => false,
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Tautan tidak valid atau sudah kedaluwarsa. Minta tautan baru lewat menu "Lupa kata sandi?".',
            ]);
        }

        return redirect()->route('login')->with('success', 'Kata sandi berhasil disimpan. Silakan masuk dengan kata sandi baru.');
    }

    /**
     * Kirim email "Akun sudah dibuat" berisi tautan buat kata sandi. Mengembalikan false bila gagal
     * (akun tetap dibuat; admin bisa mengirim ulang atau memberi kata sandi sementara).
     */
    public static function sendAccountInvite(User $user): bool
    {
        try {
            $token = Password::broker('invites')->createToken($user);
            $user->notify(new AkunGuruDibuat($token));

            return true;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email akun baru', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
