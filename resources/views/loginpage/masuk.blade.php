@extends('layouts.auth')

@section('title', 'Masuk guru')

@section('content')
    <h1 class="font-display text-[1.75rem] font-bold leading-tight text-ink">Selamat Datang, Guru!</h1>
    <p class="mt-1 text-sm text-ink-2">Masuk dengan akun pengajar SMP Islam Parung.</p>

    @if (session('success'))
        <p class="mt-5 rounded-lg border border-l-4 border-line border-l-school bg-school-tint px-3.5 py-2.5 text-sm text-ink" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <p class="mt-5 rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert">{{ $errors->first() }}</p>
    @endif

    <form id="loginForm" action="{{ route('login.post') }}" method="POST" class="mt-6 space-y-4" data-busy-text="Memproses…">
        @csrf
        <div>
            <label for="email" class="ui-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@sekolah.sch.id" autocomplete="email" required autofocus class="ui-input">
        </div>
        <div>
            <label for="password" class="ui-label">Kata sandi</label>
            <div class="relative">
                <input type="password" id="password" name="password" autocomplete="current-password" required class="ui-input pr-24">
                <button type="button" id="togglePasswordBtn" data-toggle-pass="password" aria-pressed="false" aria-label="Tampilkan kata sandi" class="absolute inset-y-0 right-0 min-w-[44px] px-3 text-sm font-semibold text-ink-2 hover:text-ink">Lihat</button>
            </div>
        </div>
        <label for="remember" class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-ink-2">
            <input type="checkbox" id="remember" name="remember" class="h-4 w-4 cursor-pointer accent-[rgb(var(--c-green))]">
            Ingat saya di perangkat ini
        </label>
        <button type="submit" id="submitBtn" class="ui-btn ui-btn-primary w-full">Masuk</button>
    </form>

    <div class="mt-6 space-y-1.5 border-t border-line pt-5 text-center text-sm text-ink-2">
        <p><a href="{{ route('password.request') }}" class="font-semibold text-school hover:underline">Lupa kata sandi?</a> Kami kirim tautan ke email Anda.</p>
        <p class="text-[13px] text-ink-3">Akun guru dibuat oleh admin sekolah.</p>
    </div>
@endsection
