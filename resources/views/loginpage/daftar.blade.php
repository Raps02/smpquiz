<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Pengajar - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    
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
    <main class="flex-grow flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200/90 shadow-xl overflow-hidden">

            <!-- Sisi Kanan: Form Registrasi -->
            <div class="col-span-1 md:col-span-7 p-6 sm:p-10 flex flex-col justify-center">
                <div class="mb-5">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                        Daftar Akun Pengajar
                    </h1>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">
                        Lengkapi identitas guru untuk mulai membuat kuis
                    </p>
                </div>

                <!-- Alert Error Validasi -->
                @if ($errors->any())
                    <div class="mb-5 p-3.5 bg-rose-50 border-l-4 border-rose-500 text-rose-700 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                        <i data-lucide="triangle-alert" class="w-5 h-5 text-rose-600 shrink-0" aria-hidden="true"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form id="registerForm" action="{{ route('register.post') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <!-- Nama Lengkap -->
                    <div class="space-y-1.5">
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Nama Lengkap (beserta gelar)
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="user" class="w-4 h-4" aria-hidden="true"></i>
                            </div>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                value="{{ old('name') }}"
                                placeholder="Contoh: Siti Rahmawati, S.Pd." 
                                class="w-full pl-10 pr-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-2xl text-slate-900 text-sm font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all min-h-[48px]"
                                required
                            >
                        </div>
                    </div>

                    <!-- Email Sekolah -->
                    <div class="space-y-1.5">
                        <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            Email Aktif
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
                                placeholder="guru@smpip.sch.id" 
                                class="w-full pl-10 pr-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-2xl text-slate-900 text-sm font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all min-h-[48px]" 
                                required
                            >
                        </div>
                    </div>

                    <!-- Password Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <!-- Password -->
                        <div class="space-y-1.5">
                            <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    placeholder="Min. 8 karakter" 
                                    class="w-full pl-3.5 pr-10 py-3 bg-slate-50 border-2 border-slate-200 rounded-2xl text-slate-900 text-sm font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all min-h-[48px]" 
                                    required
                                >
                                <button type="button" class="btnTogglePass min-w-[40px] min-h-[40px] absolute inset-y-0 right-0 flex items-center justify-center text-slate-400 hover:text-slate-700" data-target="password" aria-label="Toggle password">
                                    <i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Konfirmasi Password -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                    Ulangi Sandi
                                </label>
                                <span id="matchFeedback" class="hidden text-[10px] font-bold text-emerald-600">✓ Cocok</span>
                            </div>
                            <div class="relative">
                                <input 
                                    type="password" 
                                    id="password_confirmation" 
                                    name="password_confirmation" 
                                    placeholder="Ulangi sandi" 
                                    class="w-full pl-3.5 pr-10 py-3 bg-slate-50 border-2 border-slate-200 rounded-2xl text-slate-900 text-sm font-semibold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-500/10 transition-all min-h-[48px]" 
                                    required
                                >
                                <button type="button" class="btnTogglePass min-w-[40px] min-h-[40px] absolute inset-y-0 right-0 flex items-center justify-center text-slate-400 hover:text-slate-700" data-target="password_confirmation" aria-label="Toggle confirm password">
                                    <i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password Strength Meter Visual (Pure Vanilla JS) -->
                    <div class="space-y-1 pt-0.5">
                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                            <span>Kekuatan Kata Sandi:</span>
                            <span id="strengthText" class="font-bold text-slate-400">-</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden flex gap-1">
                            <div id="bar1" class="h-full w-1/3 bg-slate-200 rounded-full transition-colors"></div>
                            <div id="bar2" class="h-full w-1/3 bg-slate-200 rounded-full transition-colors"></div>
                            <div id="bar3" class="h-full w-1/3 bg-slate-200 rounded-full transition-colors"></div>
                        </div>
                    </div>

                    <!-- Persetujuan Ketentuan -->
                    <div class="flex items-start gap-2.5 pt-2">
                        <input 
                            type="checkbox" 
                            id="terms" 
                            name="terms" 
                            class="mt-0.5 w-4 h-4 rounded border-2 border-slate-300 text-brand-emerald focus:ring-brand-emerald cursor-pointer shrink-0" 
                            required
                        >
                        <label for="terms" class="text-xs text-slate-600 cursor-pointer leading-relaxed">
                            Saya menyetujui ketentuan penggunaan portal kuis dan menyatakan bahwa saya adalah tenaga pengajar di lingkungan SMP Islam Parung.
                        </label>
                    </div>

                    <!-- Tombol Submit -->
                    <button 
                        type="submit" 
                        id="registerSubmitBtn" 
                        class="min-h-[50px] w-full flex items-center justify-center gap-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold text-sm sm:text-base py-3 px-6 rounded-2xl transition duration-150 transform active:scale-95 shadow-md shadow-emerald-900/15 group mt-2">
                        <span id="regBtnText">Daftar Akun Sekarang</span>
                        <i data-lucide="arrow-right" id="regBtnIcon" class="w-4 h-4 stroke-[2.5] transition-transform group-hover:translate-x-1" aria-hidden="true"></i>
                        <span id="regSpinner" class="hidden items-center gap-2">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin" aria-hidden="true"></i>
                            <span>Mendaftarkan akun...</span>
                        </span>
                    </button>
                </form>

                <!-- Footer Tautan Masuk -->
                <div class="mt-5 pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
                    Sudah memiliki akun pengajar? 
                    <a href="{{ route('login') }}" class="font-extrabold text-brand-emerald hover:underline ml-1">
                        Masuk di Sini
                    </a>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer Simple -->
    <footer class="p-4 text-center text-xs text-slate-400">
        &copy; 2026 SMP Islam Parung. Portal Kuis Interaktif.
    </footer>

    <!-- Pure Vanilla JS -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // 1. Toggle Password Visibility
            document.querySelectorAll('.btnTogglePass').forEach(btn => {
                btn.addEventListener('click', () => {
                    const targetId = btn.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    if (!input) return;
                    const isPass = input.getAttribute('type') === 'password';
                    input.setAttribute('type', isPass ? 'text' : 'password');
                    btn.innerHTML = `<i data-lucide="${isPass ? 'eye-off' : 'eye'}" class="w-4 h-4" aria-hidden="true"></i>`;
                    if (typeof lucide !== 'undefined') {
                        lucide.createIcons();
                    }
                });
            });

            // 2. Password Strength Meter
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('password_confirmation');
            const bar1 = document.getElementById('bar1');
            const bar2 = document.getElementById('bar2');
            const bar3 = document.getElementById('bar3');
            const strengthText = document.getElementById('strengthText');
            const matchFeedback = document.getElementById('matchFeedback');

            function checkStrength(val) {
                let score = 0;
                if (val.length >= 8) score++;
                if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
                if (/\d/.test(val) || /[^A-Za-z0-9]/.test(val)) score++;

                bar1.className = 'h-full w-1/3 rounded-full transition-colors bg-slate-200';
                bar2.className = 'h-full w-1/3 rounded-full transition-colors bg-slate-200';
                bar3.className = 'h-full w-1/3 rounded-full transition-colors bg-slate-200';

                if (val.length === 0) {
                    strengthText.textContent = '-';
                    strengthText.className = 'font-bold text-slate-400';
                } else if (score <= 1) {
                    bar1.classList.remove('bg-slate-200');
                    bar1.classList.add('bg-rose-500');
                    strengthText.textContent = 'Lemah';
                    strengthText.className = 'font-bold text-rose-500';
                } else if (score === 2) {
                    bar1.classList.remove('bg-slate-200');
                    bar1.classList.add('bg-amber-500');
                    bar2.classList.remove('bg-slate-200');
                    bar2.classList.add('bg-amber-500');
                    strengthText.textContent = 'Sedang';
                    strengthText.className = 'font-bold text-amber-500';
                } else {
                    bar1.classList.remove('bg-slate-200');
                    bar1.classList.add('bg-emerald-500');
                    bar2.classList.remove('bg-slate-200');
                    bar2.classList.add('bg-emerald-500');
                    bar3.classList.remove('bg-slate-200');
                    bar3.classList.add('bg-emerald-500');
                    strengthText.textContent = 'Kuat & Aman';
                    strengthText.className = 'font-bold text-emerald-600';
                }
            }

            passwordInput?.addEventListener('input', (e) => {
                checkStrength(e.target.value);
                checkMatch();
            });

            function checkMatch() {
                if (!confirmInput || !passwordInput) return;
                if (confirmInput.value.length > 0 && confirmInput.value === passwordInput.value) {
                    matchFeedback?.classList.remove('hidden');
                } else {
                    matchFeedback?.classList.add('hidden');
                }
            }

            confirmInput?.addEventListener('input', checkMatch);

            // 3. Form Submit State
            const regForm = document.getElementById('registerForm');
            const submitBtn = document.getElementById('registerSubmitBtn');
            const btnText = document.getElementById('regBtnText');
            const btnIcon = document.getElementById('regBtnIcon');
            const spinner = document.getElementById('regSpinner');

            regForm?.addEventListener('submit', () => {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-90', 'cursor-not-allowed');
                btnText.classList.add('hidden');
                btnIcon?.classList.add('hidden');
                spinner.classList.remove('hidden');
                spinner.classList.add('flex');
            });
        });
    </script>
</body>
</html>