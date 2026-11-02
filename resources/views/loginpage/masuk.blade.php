<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal Guru - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Tailwind CSS (Support CDN Fallback) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        brand: {
                            emerald: '#047857',
                            emeraldHover: '#065F46',
                            emeraldDark: '#064E3B',
                            yellow: '#EAB308',
                            yellowHover: '#CA8A04',
                            dark: '#0F172A',
                            surface: '#F8FAFC'
                        }
                    },
                    backgroundImage: {
                        'grid-pattern': "url(\"data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h40v40H0V0zm1 1h38v38H1V1z' fill='%23cbd5e1' fill-opacity='0.25' fill-rule='evenodd'/%3E%3C/svg%3E\")",
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-brand-surface bg-grid-pattern font-sans text-brand-dark antialiased min-h-screen flex flex-col justify-between selection:bg-brand-emerald selection:text-white">

    <!-- Top Navigation Bar / Tombol Kembali -->
    <header class="p-4 sm:p-6 flex items-center justify-between max-w-7xl mx-auto w-full">
        <a href="{{ url('/') }}" class="min-h-[48px] inline-flex items-center gap-2 text-xs sm:text-sm font-extrabold text-slate-700 hover:text-brand-emerald transition-colors bg-white/90 backdrop-blur-md px-4 py-2.5 rounded-2xl border border-slate-200 shadow-sm active:scale-95 focus:outline-none focus:ring-2 focus:ring-brand-emerald">
            <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i>
            <span>Kembali ke Beranda</span>
        </a>

        <div class="flex items-center gap-2">
            <img src="{{ asset('logosmp.png') }}" alt="Logo SMP Islam Parung" class="h-8 w-auto">
        </div>
    </header>

    <!-- Main Container: Split Grid di Desktop -->
    <main class="grow flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200/90 shadow-xl overflow-hidden ">

            <!-- Sisi Kanan: Form Autentikasi Pengajar -->
            <div class="col-span-1 md:col-span-7 p-6 sm:p-10 flex flex-col justify-center">
                <div class="mb-6">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Selamat Datang, Guru!
                    </h1>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">
                        Masuk dengan akun pengajar SMP Islam Parung Anda
                    </p>
                </div>

                <!-- Alert Error -->
                @if ($errors->any())
                    <div class="mb-5 p-3.5 bg-rose-50 border-l-4 border-rose-500 text-rose-700 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                        <i data-lucide="triangle-alert" class="w-5 h-5 text-rose-600 shrink-0" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <!-- Form Login -->
                <form id="loginForm" action="{{ route('login.post') }}" method="POST" class="space-y-4 sm:space-y-5">
                    @csrf
                    
                    <!-- Input Email -->
                    <div class="space-y-1.5">
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Email Terdaftar
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="mail" class="w-4 h-4" aria-hidden="true"></i>
                            </div>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="{{ old('email') }}"
                                placeholder="guru@gmail.com" 
                                class="w-full pl-10 pr-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-2xl text-slate-900 text-sm font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all min-h-[48px]"
                                required
                            >
                        </div>
                    </div>

                    <!-- Input Kata Sandi -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Kata Sandi
                            </label>
                            <a href="#" class="text-xs font-bold text-brand-emerald hover:underline" tabindex="-1">
                                Lupa sandi?
                            </a>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="key" class="w-4 h-4" aria-hidden="true"></i>
                            </div>
                            <input 
                                type="password" 
                                id="password" 
                                name="password" 
                                placeholder="••••••••" 
                                class="w-full pl-10 pr-12 py-3 bg-slate-50 border-2 border-slate-200 rounded-2xl text-slate-900 text-sm font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all min-h-[48px]"
                                required
                            >
                            <button 
                                type="button" 
                                id="togglePasswordBtn" 
                                aria-label="Tampilkan atau sembunyikan kata sandi" 
                                class="min-w-[44px] min-h-[44px] absolute inset-y-0 right-0 flex items-center justify-center text-slate-400 hover:text-slate-700 focus:outline-none">
                                <i data-lucide="eye" id="eyeIcon" class="w-4 h-4" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Ingat Saya -->
                    <div class="flex items-center gap-2">
                        <input 
                            type="checkbox" 
                            id="remember" 
                            name="remember" 
                            class="w-4 h-4 rounded border-2 border-slate-300 text-brand-emerald focus:ring-brand-emerald cursor-pointer"
                        >
                        <label for="remember" class="text-xs font-semibold text-slate-600 cursor-pointer select-none">
                            Ingat sesi saya di perangkat ini
                        </label>
                    </div>

                    <!-- Tombol Masuk -->
                    <button 
                        type="submit" 
                        id="submitBtn" 
                        class="min-h-[50px] w-full flex items-center justify-center gap-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold text-sm sm:text-base py-3 px-6 rounded-2xl transition duration-150 transform active:scale-95 shadow-md shadow-emerald-900/15 group">
                        <span id="btnText">Masuk ke Portal</span>
                        <i data-lucide="arrow-right" id="btnIcon" class="w-4 h-4 stroke-[2.5] transition-transform group-hover:translate-x-1" aria-hidden="true"></i>
                        <span id="btnSpinner" class="hidden items-center gap-2">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin" aria-hidden="true"></i>
                            <span>Memproses...</span>
                        </span>
                    </button>
                </form>

                <!-- Footer Tautan Daftar -->
                <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500">
                    Belum memiliki akun pengajar? 
                    <a href="{{ route('register') }}" class="font-extrabold text-brand-emerald hover:underline ml-1">
                        Daftar Akun Baru
                    </a>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer Simple -->
    <footer class="p-4 text-center text-xs text-slate-400">
        &copy; 2026 SMP Islam Parung. Portal Kuis Interaktif.
    </footer>

    <!-- Pure Vanilla JS Handler -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // 1. Toggle Password Visibility
            const passwordInput = document.getElementById('password');
            const togglePasswordBtn = document.getElementById('togglePasswordBtn');

            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', () => {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    
                    togglePasswordBtn.innerHTML = `<i data-lucide="${isPassword ? 'eye-off' : 'eye'}" id="eyeIcon" class="w-4 h-4" aria-hidden="true"></i>`;
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                });
            }

            // 2. Demo Credentials Click Fill
            const demoButtons = document.querySelectorAll('.demo-acc-btn');
            const emailInput = document.getElementById('email');

            demoButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const email = btn.getAttribute('data-email');
                    const pass = btn.getAttribute('data-password');
                    if (emailInput) emailInput.value = email;
                    if (passwordInput) passwordInput.value = pass;
                    emailInput?.focus();
                });
            });

            // 3. Submit Loading State
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnIcon = document.getElementById('btnIcon');
            const btnSpinner = document.getElementById('btnSpinner');

            loginForm?.addEventListener('submit', () => {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-90', 'cursor-not-allowed');
                btnText.classList.add('hidden');
                if (btnIcon) btnIcon.classList.add('hidden');
                btnSpinner.classList.remove('hidden');
                btnSpinner.classList.add('flex');
            });
        });
    </script>
</body>
</html>