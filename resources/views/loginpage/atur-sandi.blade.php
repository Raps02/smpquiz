@extends('layouts.auth')

@section('title', $isNewAccount ? 'Buat kata sandi' : 'Atur ulang kata sandi')

@section('content')
    <h1 class="font-display text-[1.75rem] font-bold leading-tight text-ink">{{ $isNewAccount ? 'Buat kata sandi' : 'Atur ulang kata sandi' }}</h1>
    <p class="mt-1 text-sm text-ink-2">{{ $isNewAccount ? 'Buat kata sandi untuk akun guru Anda, lalu masuk ke QuizMaster.' : 'Buat kata sandi baru untuk akun guru Anda.' }}</p>

    @if ($errors->any())
        <p class="mt-5 rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert">{{ $errors->first() }}</p>
    @endif

    <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-4" data-busy-text="Menyimpan…">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if($isNewAccount)<input type="hidden" name="akun" value="1">@endif
        <div>
            <label for="email" class="ui-label">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required class="ui-input" @if($email) readonly @endif>
        </div>
        <div>
            <label for="password" class="ui-label">Kata sandi baru</label>
            <div class="relative">
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required autofocus class="ui-input pr-12">
                @include('partials.password-toggle', ['target' => 'password'])
            </div>
            <p class="ui-hint mt-1">Minimal 8 karakter.</p>
        </div>
        <div>
            <label for="password_confirmation" class="ui-label">Ulangi kata sandi</label>
            <div class="relative">
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required class="ui-input pr-12">
                @include('partials.password-toggle', ['target' => 'password_confirmation'])
            </div>
            <p id="passwordMatch" class="mt-1 hidden text-[13px] font-semibold" aria-live="polite"></p>
        </div>
        <button type="submit" class="ui-btn ui-btn-primary w-full">Simpan kata sandi</button>
    </form>
@endsection
