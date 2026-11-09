<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    @include('partials.design-system')
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    @include('partials.tailwind-theme')
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">

    <header class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-4 py-4 sm:px-6">
        <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center gap-1 text-sm font-semibold text-ink-2 hover:text-ink">
            <i data-lucide="chevron-left" class="h-4 w-4" aria-hidden="true"></i>Beranda
        </a>
        <button type="button" data-theme-toggle class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Ganti tema">
            <i data-lucide="moon" class="qm-theme-moon h-5 w-5" aria-hidden="true"></i>
            <i data-lucide="sun" class="qm-theme-sun h-5 w-5" aria-hidden="true"></i>
        </button>
    </header>

    <main class="flex flex-1 items-start justify-center px-4 pb-10 pt-2 sm:items-center sm:px-6">
        <div class="w-full max-w-md">
            @include('partials.brand-logos', ['size' => 'lg', 'center' => true])
            <p class="mt-2 text-center text-[13px] text-ink-3">Kolaborasi SMP Islam Parung &amp; Universitas Pamulang</p>

            <div class="ui-card relative mt-6 p-6 shadow-[0_18px_40px_-24px_rgb(var(--c-shadow)/0.45)] sm:p-8">
                @yield('content')
            </div>

            <p class="mt-6 text-center text-[13px] text-ink-3">&copy; {{ date('Y') }} SMP Islam Parung</p>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') lucide.createIcons();

            // Tampilkan / sembunyikan kata sandi
            document.querySelectorAll('[data-toggle-pass]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById(btn.dataset.togglePass);
                    if (!input) return;
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    const label = show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.setAttribute('aria-label', label);
                    btn.title = label;
                    btn.querySelector('[data-eye="show"]')?.classList.toggle('hidden', show);
                    btn.querySelector('[data-eye="hide"]')?.classList.toggle('hidden', !show);
                    input.focus();
                });
            });

            // Atur sandi: beri tahu langsung apakah kedua kata sandi sudah sama (cegah salah ketik)
            const pass1 = document.getElementById('password');
            const pass2 = document.getElementById('password_confirmation');
            const match = document.getElementById('passwordMatch');
            if (pass1 && pass2 && match) {
                const check = () => {
                    if (!pass2.value) { match.classList.add('hidden'); return; }
                    const same = pass1.value === pass2.value;
                    match.textContent = same ? '✓ Kata sandi sudah sama' : 'Kata sandi belum sama';
                    match.className = 'mt-1 text-[13px] font-semibold ' + (same ? 'text-school' : 'text-danger');
                };
                pass1.addEventListener('input', check);
                pass2.addEventListener('input', check);
            }

            // Status kirim
            document.querySelectorAll('form[data-busy-text]').forEach(form => {
                form.addEventListener('submit', () => {
                    const btn = form.querySelector('button[type=submit]');
                    if (!btn) return;
                    btn.disabled = true;
                    btn.textContent = form.dataset.busyText;
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
