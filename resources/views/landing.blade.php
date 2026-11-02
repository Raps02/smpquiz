<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Kuis Interaktif - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    <link rel="shortcut icon" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    
    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600;800&display=swap" rel="stylesheet">
    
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

    <style>
        /* Modern Reveal on Scroll */
        .reveal {
            opacity: 0;
            transform: translateY(24px);
            transition: opacity 0.55s cubic-bezier(0.16, 1, 0.3, 1), transform 0.55s cubic-bezier(0.16, 1, 0.3, 1);
            will-change: transform, opacity;
        }
        .reveal.active {
            opacity: 1;
            transform: translateY(0);
        }
        .delay-100 { transition-delay: 100ms; }
        .delay-200 { transition-delay: 200ms; }
        .delay-300 { transition-delay: 300ms; }

        /* Card Hover Super Halus (Hardware Accelerated via GPU) */
        .qm-card-hover {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), 
                        box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1),
                        border-color 0.25s ease;
            will-change: transform, box-shadow;
        }
        .qm-card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.07);
        }

        /* Fallback Aksesibilitas prefers-reduced-motion */
        @media (prefers-reduced-motion: reduce) {
            .reveal {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
            .qm-card-hover, .qm-card-hover:hover {
                transform: none !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="bg-brand-surface bg-grid-pattern font-sans text-brand-dark antialiased min-h-screen flex flex-col justify-between selection:bg-brand-emerald selection:text-white">

    <!-- Header / Navbar Bersih & Aksesibel -->
    <header class="bg-white/90 backdrop-blur-md border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <!-- Logo Sekolah -->
                <a href="{{ url('/') }}" class="flex items-center gap-3 group focus:outline-none focus:ring-2 focus:ring-brand-emerald rounded-2xl p-1" aria-label="Beranda SMP Islam Parung">
                    <img src="{{ asset('logosmp.png') }}" alt="Logo SMP Islam Parung" class="h-9 sm:h-11 w-auto transition-transform group-hover:scale-105 duration-200">
                </a>
                
                <!-- CTA Masuk Guru -->
                <nav class="flex items-center gap-3">
                    <a href="{{ route('login') }}" class="min-h-[48px] inline-flex items-center gap-2.5 text-xs sm:text-sm font-extrabold text-slate-800 bg-white hover:bg-slate-50 border-2 border-slate-200 px-5 py-2.5 rounded-2xl transition duration-150 shadow-sm active:scale-95 group focus:outline-none focus:ring-2 focus:ring-brand-emerald">
                        <div class="w-7 h-7 rounded-xl bg-emerald-50 text-brand-emerald flex items-center justify-center group-hover:bg-brand-emerald group-hover:text-white transition-colors">
                            <i data-lucide="shield" class="w-4 h-4" aria-hidden="true"></i>
                        </div>
                        <span>Login Quiz</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Hero Section: PIN Card & Modern Bento Showcase -->
    <main class="flex-grow flex items-center py-8 sm:py-12 lg:py-16 px-4 sm:px-6 overflow-hidden">
        <div class="max-w-7xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
            
            <!-- Kolom Kiri: Form Masuk PIN Kuis -->
            <section class="lg:col-span-5 flex flex-col space-y-7 relative z-10">
                
                <!-- Headline Area -->
                <div class="space-y-4 text-center lg:text-left reveal">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-50 text-brand-emerald text-xs font-extrabold border border-emerald-200/80 shadow-sm">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                        </span>
                        Sesi Kuis Kelas Aktif
                    </div>
                    
                    <h1 class="text-3xl sm:text-5xl lg:text-5xl font-black tracking-tight text-slate-900 leading-[1.15]">
                        Uji Nyalimu, <br class="hidden sm:block">
                        <span class="text-brand-emerald">Buktikan Prestasimu!</span>
                    </h1>
                    <p class="text-slate-600 text-sm sm:text-base max-w-md mx-auto lg:mx-0 leading-relaxed">
                        Masukkan 6 digit kode PIN dari layar proyektor kelas guru untuk langsung bergabung ke arena evaluasi seru.
                    </p>
                </div>

                <!-- Form Card Utama (Input PIN Gamified) -->
                <div id="pinCard" class="w-full bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-[0_20px_45px_-12px_rgba(0,0,0,0.07)] qm-card-hover reveal delay-100">
                    
                    @if (!empty($activeSession))
                        <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border-2 border-emerald-300 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0 w-full sm:w-auto">
                                <div class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shrink-0 shadow-sm">
                                    🎮
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-200/70 text-emerald-900 text-[10px] font-black uppercase tracking-wider">
                                            Sesi Aktif
                                        </span>
                                        <span class="font-mono text-xs font-black text-emerald-800">
                                            PIN: {{ $activeSession->room_code }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-bold text-slate-800 truncate mt-0.5">
                                        {{ $activeParticipant ? 'Pemain: ' . $activeParticipant->student_name : ($activeSession->quiz_title ?? 'Kuis Berlangsung') }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 w-full sm:w-auto shrink-0">
                                <a href="{{ $activeSession->status === 'playing' ? route('game.play', ['room_code' => $activeSession->room_code]) : route('game.waiting', ['room_code' => $activeSession->room_code]) }}" class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-brand-emerald hover:bg-emerald-600 text-white text-xs font-black transition-all shadow-md active:scale-95">
                                    <span>Lanjut Main</span>
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </a>
                                <a href="{{ route('game.leave', ['room_code' => $activeSession->room_code]) }}" class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 text-xs font-extrabold transition-all shadow-xs active:scale-95" title="Keluar dari Sesi">
                                    <span>Keluar</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-5 p-3.5 bg-rose-50 border-l-4 border-rose-500 text-rose-700 rounded-xl text-xs sm:text-sm font-semibold flex items-center gap-2.5">
                            <i data-lucide="triangle-alert" class="w-5 h-5 text-rose-500 shrink-0" aria-hidden="true"></i>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form id="joinForm" action="{{ route('game.join') }}" method="POST" class="space-y-5">
                        @csrf
                        
                        <div class="space-y-2">
                            <label for="game-pin" class="block text-xs font-bold uppercase tracking-wider text-slate-700 text-center sm:text-left">
                                Masukkan PIN Permainan
                            </label>
                            
                            <!-- Input 6 Digit -->
                            <div class="relative">
                                <input 
                                    type="text" 
                                    id="game-pin" 
                                    name="pin" 
                                    value="{{ old('pin', request()->query('pin')) }}"
                                    placeholder="000 000" 
                                    inputmode="numeric"
                                    pattern="[0-9 ]*"
                                    maxlength="7"
                                    autocomplete="off"
                                    class="w-full text-center text-4xl sm:text-5xl font-black font-mono tracking-[0.2em] text-slate-900 bg-slate-50 border-2 border-slate-200 rounded-2xl py-4 sm:py-5 outline-none focus:border-brand-emerald focus:bg-white focus:ring-4 focus:ring-emerald-500/10 transition-all placeholder:text-slate-300"
                                    required
                                    aria-describedby="pinHelp"
                                >
                            </div>
                            
                            <p id="pinErrorMsg" class="hidden text-xs text-rose-600 font-semibold flex items-center gap-1.5 mt-2">
                                <i data-lucide="circle-alert" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
                                <span>Masukkan 6 digit angka kode PIN yang valid.</span>
                            </p>
                        </div>
                        <!-- Tombol Submit Mulai -->
                        <button 
                            type="submit" 
                            id="joinBtn"
                            class="relative w-full min-h-[52px] flex items-center justify-center gap-2.5 bg-brand-yellow hover:bg-brand-yellowHover text-slate-950 font-black text-base sm:text-lg py-4 px-6 rounded-2xl transition duration-150 transform active:scale-95 shadow-md shadow-yellow-500/15 group overflow-hidden mt-4">
                            
                            <span id="joinText">Mulai Bermain</span>
                            <i data-lucide="arrow-right" id="joinIcon" class="w-5 h-5 stroke-[2.5] transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true"></i>

                            <span id="joinSpinner" class="hidden items-center gap-2">
                                <i data-lucide="loader-2" class="w-5 h-5 animate-spin" aria-hidden="true"></i>
                                <span>Memverifikasi PIN...</span>
                            </span>
                        </button>
                    </form>

                    <!-- Hint Informasi -->
                    <div id="pinHelp" class="mt-5 flex items-start gap-3 text-xs text-slate-500 bg-slate-50 p-3.5 rounded-2xl border border-slate-100">
                        <i data-lucide="info" class="w-4 h-4 text-brand-emerald shrink-0 mt-0.5" aria-hidden="true"></i>
                        <p class="leading-relaxed">Belum memiliki PIN? Perhatikan layar proyektor di depan kelas atau tanyakan kepada Guru pengampu mata pelajaran.</p>
                    </div>
                </div>
            </section>

            <!-- Kolom Kanan: Bento Grid Showcase (21st.dev Style) -->
            <section class="lg:col-span-7 hidden md:block reveal delay-200">
                <div class="grid grid-cols-12 gap-4 p-4 bg-white rounded-3xl border border-slate-200/90 shadow-sm">

                    <!-- Kotak 1: Proyektor Kelas PIN Snippet (Span 5) -->
                    <div class="col-span-5 bg-emerald-50/70 border border-emerald-200 p-6 rounded-2xl flex flex-col justify-between min-h-[220px]">
                        <div>
                            <div class="flex items-center gap-2 text-brand-emerald">
                                <i data-lucide="tv" class="w-4 h-4" aria-hidden="true"></i>
                                <span class="text-[11px] font-extrabold uppercase tracking-wider">Layar Proyektor</span>
                            </div>
                            <h3 class="text-base font-extrabold text-slate-900 mt-2">Masuk Kuis Kilat</h3>
                            <p class="text-xs text-slate-600 mt-1">Cukup ketik PIN tanpa perlu akun untuk siswa.</p>
                        </div>

                        <div class="p-3 bg-white border border-emerald-300 rounded-xl text-center shadow-sm">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Contoh PIN</span>
                            <span class="font-mono text-2xl font-black text-brand-emerald tracking-wider">682 910</span>
                        </div>
                    </div>

                    <!-- Kotak 4: Leaderboard Top 3 Widget (Span 6) -->
                    <div class="col-span-6 bg-slate-50 border border-slate-200 p-4 rounded-2xl flex flex-col justify-between min-h-[190px]">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <div class="flex items-center gap-1.5 text-xs font-extrabold text-slate-800">
                                <i data-lucide="award" class="w-4 h-4 text-brand-yellow" aria-hidden="true"></i>
                                <span>Papan Peringkat Kelas</span>
                            </div>
                            <span class="text-[10px] font-bold text-rose-600 bg-rose-100 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                Live
                            </span>
                        </div>

                        <div class="space-y-1.5 my-2">
                            <div class="flex items-center justify-between text-xs p-1.5 rounded-lg bg-white border border-slate-200">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-md bg-amber-100 text-amber-700 font-bold text-[10px] flex items-center justify-center">#1</span>
                                    <span class="font-bold text-slate-800">Rian Hidayat</span>
                                </div>
                                <span class="font-mono font-bold text-brand-emerald">2,450 pts</span>
                            </div>
                            <div class="flex items-center justify-between text-xs p-1.5 rounded-lg bg-white border border-slate-200">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-md bg-slate-200 text-slate-700 font-bold text-[10px] flex items-center justify-center">#2</span>
                                    <span class="font-bold text-slate-800">Nabila Zahra</span>
                                </div>
                                <span class="font-mono font-bold text-brand-emerald">2,320 pts</span>
                            </div>
                            <div class="flex items-center justify-between text-xs p-1.5 rounded-lg bg-white border border-slate-200">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-md bg-amber-700/10 text-amber-900 font-bold text-[10px] flex items-center justify-center">#3</span>
                                    <span class="font-bold text-slate-800">Dimas Pratama</span>
                                </div>
                                <span class="font-mono font-bold text-brand-emerald">2,190 pts</span>
                            </div>
                        </div>

                        <span class="text-[10px] text-slate-400 text-center block">Update otomatis setiap pergantian soal</span>
                    </div>

                </div>
            </section>

        </div>
    </main>

    <!-- Section: 3 Fitur Mode Permainan Kelas -->
    <section class="bg-white py-14 sm:py-20 px-4 sm:px-6 lg:px-8 border-t border-slate-200">
        <div class="max-w-7xl mx-auto">
            <div class="text-center max-w-2xl mx-auto mb-12 reveal">
                <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-brand-emerald text-xs font-extrabold uppercase tracking-wider mb-3">
                    Pengalaman Belajar Interaktif
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Tiga Mode Seru Sesuai Kebutuhan Kelas
                </h2>
                <p class="text-slate-600 text-sm sm:text-base mt-2">
                    Guru dapat menyesuaikan format evaluasi kuis agar suasana belajar selalu antusias, dinamis, dan terarah.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Mode 1: Individu -->
                <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200 qm-card-hover group reveal delay-100 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <i data-lucide="user" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mb-1.5">Kuis Individu</h3>
                        <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                            Evaluasi mandiri perorangan. Model Layar Bersama Kahoot-style yang ringan di gawai siswa.
                        </p>
                    </div>
                    <span class="inline-block mt-4 text-[10px] font-black uppercase text-brand-emerald bg-emerald-50 px-2.5 py-1 rounded-full w-fit">
                        Kahoot Style
                    </span>
                </div>

                <!-- Mode 2: RPG Boss Rush 3D -->
                <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200 qm-card-hover group reveal delay-100 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-yellow-800 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <i data-lucide="gamepad" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mb-1.5">RPG Boss Rush 3D</h3>
                        <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                            Satu kelas berkolaborasi menumbangkan monster Boss. Efek serangan terpicu saat murid menjawab benar.
                        </p>
                    </div>
                    <span class="inline-block mt-4 text-[10px] font-black uppercase text-slate-950 bg-brand-yellow px-2.5 py-1 rounded-full w-fit">
                        Game Kuis
                    </span>
                </div>

                <!-- Mode 3: Kelompok Tim -->
                <div class="p-6 rounded-3xl bg-slate-50 border border-slate-200 qm-card-hover group reveal delay-300 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center mb-5 group-hover:scale-110 transition-transform">
                            <i data-lucide="users" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
                        </div>
                        <h3 class="text-base font-extrabold text-slate-900 mb-1.5">Turnamen Tim Kelompok</h3>
                        <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                            Saling bahu membahu antaranggota kelompok kelas. Skor diakumulasi secara tim untuk melatih kerjasama aktif.
                        </p>
                    </div>
                    <span class="inline-block mt-4 text-[10px] font-black uppercase text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full w-fit">
                        Kerjasama Kelompok
                    </span>
                </div>
            </div>

    <!-- Section: Manifesto Integritas & Kejujuran Siswa -->
    <section class="bg-brand-surface py-14 sm:py-20 px-4 sm:px-6 lg:px-8 border-t border-slate-200">
        <div class="max-w-7xl mx-auto">
            <div class="text-center max-w-3xl mx-auto mb-12 reveal">
                <span class="inline-block py-1 px-3.5 rounded-full bg-amber-100 text-yellow-800 text-xs font-extrabold uppercase tracking-widest mb-3">
                    Karakter & Sportivitas
                </span>
                <h2 class="text-2xl sm:text-4xl font-extrabold text-slate-900 tracking-tight">
                    Lebih dari sekadar angka, <br>
                    <span class="text-brand-emerald">ini tentang kejujuran dan kemandirian.</span>
                </h2>
                <p class="text-slate-600 text-sm sm:text-base mt-3 leading-relaxed">
                    SMP Islam Parung menjunjung tinggi nilai akhlakul karimah. Evaluasi ini adalah cermin pemahamanmu, bukan arena saling mencontek.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Kartu 01 -->
                <div class="bg-white border-2 border-slate-200/90 p-7 rounded-3xl qm-card-hover reveal delay-100">
                    <div class="text-4xl font-black text-slate-200 mb-4 font-mono">01</div>
                    <h3 class="text-base font-extrabold text-slate-900 mb-2">Integritas Diri</h3>
                    <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                        Fokus pada layar sendiri. Nilai murni hasil usaha sendiri jauh lebih berkah daripada nilai tinggi hasil ketidakjujuran.
                    </p>
                </div>

                <!-- Kartu 02 -->
                <div class="bg-white border-2 border-slate-200/90 p-7 rounded-3xl qm-card-hover reveal delay-200">
                    <div class="text-4xl font-black text-slate-200 mb-4 font-mono">02</div>
                    <h3 class="text-base font-extrabold text-slate-900 mb-2">Sportivitas Tinggi</h3>
                    <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                        Jika salah, jadikan cambuk untuk belajar lebih giat. Jika juara, tetaplah rendah hati dan bantu teman yang masih kesulitan.
                    </p>
                </div>

                <!-- Kartu 03 -->
                <div class="bg-white border-2 border-slate-200/90 p-7 rounded-3xl qm-card-hover reveal delay-300">
                    <div class="text-4xl font-black text-slate-200 mb-4 font-mono">03</div>
                    <h3 class="text-base font-extrabold text-slate-900 mb-2">Hargai Suasana Kelas</h3>
                    <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">
                        Jaga ketenangan selama sesi berlangsung. Beri ruang bagi seluruh teman sekelas untuk berkonsentrasi secara maksimal.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Section FAQ Accordion (Pure Vanilla JS) -->
    <section class="bg-white py-14 sm:py-20 px-4 sm:px-6 lg:px-8 border-t border-slate-200">
        <div class="max-w-3xl mx-auto">
            <div class="text-center mb-10 reveal">
                <span class="inline-block px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-extrabold uppercase tracking-wider mb-2">
                    Tanya Jawab
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                    Pertanyaan Seputar Kuis
                </h2>
            </div>

            <div class="space-y-3.5" id="faqAccordion">
                <!-- FAQ 1 -->
                <div class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/50">
                    <button type="button" class="faq-toggle w-full min-h-[48px] p-5 text-left font-bold text-sm text-slate-900 flex items-center justify-between hover:bg-slate-100/60 transition-colors" aria-expanded="false">
                        <span>Apakah siswa harus mendaftar akun terlebih dahulu?</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0" aria-hidden="true"></i>
                    </button>
                    <div class="faq-content hidden px-5 pb-5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Tidak perlu. Siswa hanya perlu memasukkan 6 digit kode PIN yang ditampilkan oleh guru di layar proyektor kelas, lalu mengetikkan nama panggilan dan memilih avatar.
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/50">
                    <button type="button" class="faq-toggle w-full min-h-[48px] p-5 text-left font-bold text-sm text-slate-900 flex items-center justify-between hover:bg-slate-100/60 transition-colors" aria-expanded="false">
                        <span>Bagaimana guru membuat sesi dan bank soal baru?</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0" aria-hidden="true"></i>
                    </button>
                    <div class="faq-content hidden px-5 pb-5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Guru dapat menekan tombol <strong>Portal Guru</strong> di pojok kanan atas, masuk menggunakan akun pengajar, lalu memilih bank soal dan membagikan PIN melalui dashboard kelas.
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/50">
                    <button type="button" class="faq-toggle w-full min-h-[48px] p-5 text-left font-bold text-sm text-slate-900 flex items-center justify-between hover:bg-slate-100/60 transition-colors" aria-expanded="false">
                        <span>Apakah platform bisa dibuka di semua jenis ponsel?</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform duration-200 shrink-0" aria-hidden="true"></i>
                    </button>
                    <div class="faq-content hidden px-5 pb-5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Ya, platform ini dirancang dengan standar mobile-first sehingga ringan, responsif, dan lancar diakses melalui browser Android, iPhone, tablet, maupun komputer jinjing.
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer Global -->
    <footer class="bg-brand-dark pt-14 pb-8 border-t-4 border-brand-yellow text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-10">
                <div class="md:col-span-2 space-y-4">
                    <div class="px-3 py-1.5 rounded-xl shadow-sm inline-flex items-center w-fit">
                        <img src="{{ asset('logosmp-white.png') }}" alt="Logo SMP Islam Parung" class="h-7.5 sm:h-8 w-auto max-w-[180px] sm:max-w-none object-contain">
                    </div>
                    <p class="text-slate-400 text-xs sm:text-sm leading-relaxed max-w-sm">
                        Platform kuis kelas interaktif resmi untuk evaluasi pembelajaran yang terintegrasi, transparan, dan real-time di SMP Islam Parung.
                    </p>
                </div>
                <div>
                    <h4 class="text-white font-extrabold mb-4 text-xs uppercase tracking-wider">Akses Pengajar</h4>
                    <ul class="space-y-2.5 text-xs text-slate-400 font-semibold">
                        <li>
                            <a href="{{ route('login') }}" class="hover:text-brand-yellow transition-colors inline-flex items-center gap-1.5 min-h-[36px]">
                                <i data-lucide="log-in" class="w-3.5 h-3.5" aria-hidden="true"></i> Masuk Portal Guru
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('register') }}" class="hover:text-brand-yellow transition-colors inline-flex items-center gap-1.5 min-h-[36px]">
                                <i data-lucide="user-plus" class="w-3.5 h-3.5" aria-hidden="true"></i> Daftar Pengajar Baru
                            </a>
                        </li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-extrabold mb-4 text-xs uppercase tracking-wider">Kontak Sekolah</h4>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        SMP Islam Parung<br>
                        Jl. Raya Parung Bogor, Jawa Barat<br>
                        Yayasan Al-Manshuriyah
                    </p>
                </div>
            </div>
            
            <div class="border-t border-slate-800 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <p>&copy; 2026 SMP Islam Parung. Hak Cipta Dilindungi.</p>
                <p>Portal Kuis Pintar v2.0</p>
            </div>
        </div>
    </footer>

    <!-- Pure Vanilla JS Interaction Script -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Inisialisasi Lucide Icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // 1. Intersection Observer untuk Scroll Animations (Reveal)
            const revealElements = document.querySelectorAll('.reveal');
            if (revealElements.length > 0) {
                if (prefersReduced) {
                    revealElements.forEach(el => el.classList.add('active'));
                } else {
                    const revealObserver = new IntersectionObserver((entries, observer) => {
                        entries.forEach(entry => {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('active');
                                observer.unobserve(entry.target);
                            }
                        });
                    }, { threshold: 0.12 });

                    revealElements.forEach(el => revealObserver.observe(el));
                }
            }

            // 2. PIN Input Handling (Auto Format "000 000")
            const pinInput = document.getElementById('game-pin');
            const pinCard = document.getElementById('pinCard');
            const pinErrorMsg = document.getElementById('pinErrorMsg');
            const joinForm = document.getElementById('joinForm');
            const joinBtn = document.getElementById('joinBtn');
            const joinText = document.getElementById('joinText');
            const joinIcon = document.getElementById('joinIcon');
            const joinSpinner = document.getElementById('joinSpinner');
            const btnClearPin = document.getElementById('btnClearPin');
            const padButtons = document.querySelectorAll('.pin-pad-btn');

            function formatPin(value) {
                let raw = value.replace(/\D/g, '').substring(0, 6);
                if (raw.length > 3) {
                    return raw.substring(0, 3) + ' ' + raw.substring(3);
                }
                return raw;
            }

            pinInput.addEventListener('input', (e) => {
                e.target.value = formatPin(e.target.value);
                if (pinErrorMsg && !pinErrorMsg.classList.contains('hidden')) {
                    pinErrorMsg.classList.add('hidden');
                    pinInput.classList.remove('border-rose-400');
                }
            });

            // Pad Tombol Angka Cepat
            padButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    const digit = btn.getAttribute('data-digit');
                    let raw = pinInput.value.replace(/\D/g, '');
                    if (raw.length < 6) {
                        pinInput.value = formatPin(raw + digit);
                        pinInput.dispatchEvent(new Event('input'));
                    }
                });
            });

            if (btnClearPin) {
                btnClearPin.addEventListener('click', () => {
                    pinInput.value = '';
                    pinInput.focus();
                });
            }

            // 3. Shake Micro-Interaction dengan Web Animations API
            function triggerShake(element) {
                if (prefersReduced || !element) return;
                element.animate([
                    { transform: 'translateX(0)' },
                    { transform: 'translateX(-8px)' },
                    { transform: 'translateX(8px)' },
                    { transform: 'translateX(-5px)' },
                    { transform: 'translateX(5px)' },
                    { transform: 'translateX(0)' }
                ], { duration: 320, easing: 'ease-in-out' });
            }

            // 4. Form Submit Handler
            joinForm.addEventListener('submit', (e) => {
                const cleanPin = pinInput.value.replace(/\s+/g, '');
                
                if (cleanPin.length !== 6) {
                    e.preventDefault();
                    triggerShake(pinCard);
                    pinInput.classList.add('border-rose-400');
                    if (pinErrorMsg) pinErrorMsg.classList.remove('hidden');
                    pinInput.focus();
                    return;
                }

                // Show spinner loading state
                joinBtn.disabled = true;
                joinBtn.classList.add('opacity-90', 'cursor-not-allowed');
                joinText.classList.add('hidden');
                if (joinIcon) joinIcon.classList.add('hidden');
                joinSpinner.classList.remove('hidden');
                joinSpinner.classList.add('flex');
            });

            // 5. FAQ Accordion Toggle
            const faqToggles = document.querySelectorAll('.faq-toggle');
            faqToggles.forEach(toggle => {
                toggle.addEventListener('click', () => {
                    const content = toggle.nextElementSibling;
                    const chevron = toggle.querySelector('[data-lucide="chevron-down"], svg.lucide-chevron-down');
                    const isExpanded = !content.classList.contains('hidden');

                    // Tutup lainnya
                    document.querySelectorAll('.faq-content').forEach(c => c.classList.add('hidden'));
                    document.querySelectorAll('.faq-toggle').forEach(t => {
                        t.setAttribute('aria-expanded', 'false');
                        const icon = t.querySelector('[data-lucide="chevron-down"], svg.lucide-chevron-down');
                        if (icon) icon.classList.remove('rotate-180');
                    });

                    if (!isExpanded) {
                        content.classList.remove('hidden');
                        toggle.setAttribute('aria-expanded', 'true');
                        if (chevron) chevron.classList.add('rotate-180');
                    }
                });
            });
        });
    </script>
</body>
</html>