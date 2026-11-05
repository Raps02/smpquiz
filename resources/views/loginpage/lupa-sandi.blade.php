@extends('layouts.auth')

@section('title', 'Lupa kata sandi')

@section('content')
    <h1 class="font-display text-[1.75rem] font-bold leading-tight text-ink">Lupa kata sandi?</h1>
    <p class="mt-1 text-sm text-ink-2">Masukkan email akun guru Anda. Kami kirim tautan untuk membuat kata sandi baru ke email tersebut.</p>

    @if (session('status'))
        <p class="mt-5 rounded-lg border border-l-4 border-line border-l-school bg-school-tint px-3.5 py-2.5 text-sm text-ink" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="mt-5 rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert">{{ $errors->first() }}</p>
    @endif

    <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4" data-busy-text="Mengirim…">
        @csrf
        <div>
            <label for="email" class="ui-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="nama@gmail.com" autocomplete="email" required autofocus class="ui-input">
        </div>
        <button type="submit" class="ui-btn ui-btn-primary w-full">Kirim tautan</button>
    </form>

    <div class="mt-6 border-t border-line pt-5 text-center text-sm text-ink-2">
        <a href="{{ route('login') }}" class="font-semibold text-school hover:underline">Kembali ke halaman masuk</a>
    </div>
@endsection
