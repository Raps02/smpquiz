<?php

// app/Http/Controllers/AuthController.php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

        // Redirect dengan session flash agar modal terbuka
        return redirect()->route('register')->with('success', 'Akun pengajar berhasil dibuat. Mengalihkan ke dashboard...');
    }

    // --- PROSES LOGIN ---
    public function login(Request $request)
    {
        // 1. Validasi form
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');

        // 2. Percobaan Autentikasi
        if (Auth::attempt($credentials, $remember)) {
            // Mencegah kerentanan Session Fixation
            $request->session()->regenerate();

            return redirect()->intended('dashboard');
        }

        // 3. Jika gagal, kembalikan dengan pesan error
        return back()->withErrors([
            'email' => 'Email atau kata sandi salah.',
        ])->onlyInput('email');
    }

    // --- PROSES LOGOUT ---
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken(); // Hapus token CSRF lama

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
