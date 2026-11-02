<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lobi Proyektor: PIN {{ $session->room_code }} - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@700;900&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- QRCode.js Library (Local Client-Side Fallback) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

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
                    }
                }
            }
        }
    </script>

    <style>
        .pop-in {
            animation: popIn 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
        @keyframes popIn {
            0% { transform: scale(0.6); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        .fade-out {
            transition: all 0.3s ease-out;
            opacity: 0 !important;
            transform: scale(0.7) !important;
        }
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.6);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(51, 65, 85, 0.8);
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(4, 120, 87, 0.8);
        }
    </style>
</head>
<body class="bg-slate-950 font-sans text-white antialiased min-h-screen flex flex-col justify-between selection:bg-brand-emerald selection:text-white p-3 sm:p-5 lg:p-7 relative overflow-x-hidden">

    <!-- Glowing Background Ambient Spheres -->
    <div class="fixed top-0 left-1/4 w-[32rem] h-[32rem] bg-brand-emerald/15 rounded-full blur-[140px] pointer-events-none"></div>
    <div class="fixed bottom-0 right-1/4 w-[30rem] h-[30rem] bg-brand-yellow/10 rounded-full blur-[140px] pointer-events-none"></div>

    <!-- ========================================== -->
    <!-- 1. TOP HEADER: LOGO, JUDUL & AKSI HOST     -->
    <!-- ========================================== -->
    <header class="flex flex-wrap items-center justify-between gap-4 relative z-20 pb-4 border-b border-slate-900/90">
        <div class="flex items-center gap-3 sm:gap-4">
            <a href="{{ route('game.leave', ['room_code' => $session->room_code]) }}" onclick="event.preventDefault(); window.location.replace(this.href);" class="min-h-[46px] min-w-[46px] flex items-center justify-center rounded-2xl bg-slate-900 hover:bg-slate-800 border border-slate-800 text-slate-300 hover:text-white transition-all shadow-sm active:scale-95" title="Kembali ke Dashboard">
                <i data-lucide="arrow-left" class="w-5 h-5" aria-hidden="true"></i>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-500/10 text-rose-400 border border-rose-500/20 text-[10px] font-black uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                        <i data-lucide="radio" class="w-3 h-3 text-rose-500" aria-hidden="true"></i>
                        Lobi Layar Proyektor Kuis
                    </span>
                    @if(!empty($session->class_name))
                        <span class="text-xs text-slate-500 hidden sm:inline">&bull;</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-400/15 text-amber-300 border border-amber-400/30 text-[10px] font-black uppercase tracking-wider">
                            <i data-lucide="graduation-cap" class="w-3 h-3 text-amber-400"></i>
                            <span>Kelas {{ $session->class_name }}</span>
                        </span>
                    @endif
                    <span class="text-xs text-slate-400 font-semibold hidden sm:inline">&bull;</span>
                    <span class="text-xs text-slate-400 font-bold hidden sm:inline">
                        Mode {{ $session->mode === 'pvp_kelompok' ? 'Kelompok Tim' : 'Individu' }}
                    </span>
                </div>
                <h1 class="text-base sm:text-xl font-black text-white truncate max-w-sm sm:max-w-xl mt-0.5">
                    {{ $session->quiz_title ?? 'Kuis Interaktif SMP Islam Parung' }}
                </h1>
            </div>
        </div>

        <div class="flex items-center gap-2.5">
            <!-- Counter Siswa Terhubung -->
            <div class="px-4 py-2 rounded-2xl bg-slate-900 border border-slate-800 text-xs sm:text-sm font-extrabold text-slate-200 flex items-center gap-2.5 shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                <span id="studentCountBadge">{{ $participants->count() }} Siswa Bergabung</span>
            </div>

            <!-- Tombol Masuk ke Game (Host) -->
            <a href="{{ route('game.play', ['room_code' => $session->room_code]) }}" class="min-h-[46px] px-4 py-2 rounded-2xl bg-gradient-to-r from-amber-400 to-yellow-500 hover:from-amber-300 hover:to-yellow-400 text-slate-950 font-black text-xs sm:text-sm inline-flex items-center gap-2 shadow-lg shadow-yellow-500/20 active:scale-95 transition-transform" title="Masuk ke dalam Game sebagai Host / Guru">
                <i data-lucide="gamepad-2" class="w-4 h-4 text-slate-950"></i>
                <span>{{ $session->status === 'playing' ? 'Masuk ke Game (Host)' : 'Uji Coba Game' }}</span>
            </a>

            <!-- Tombol Layar Penuh (F11) -->
            <button type="button" id="btnFullscreen" class="min-h-[46px] min-w-[46px] flex items-center justify-center rounded-2xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:bg-slate-800 transition-colors shadow-sm" title="Mode Layar Penuh Proyektor (F11)">
                <i data-lucide="maximize" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>
    </header>

    <!-- ======================================================== -->
    <!-- 2. MAIN STAGE: BENTO HERO (PIN, BARCODE/QR & SALIN LINK) -->
    <!-- ======================================================== -->
    <main class="flex-grow flex flex-col items-center justify-start my-5 relative z-10 max-w-7xl mx-auto w-full space-y-6">
        
        <!-- BENTO CARD: PANDUAN GABUNG SISWA (HIGH VISIBILITY UNTUK PROYEKTOR) -->
        <div class="w-full bg-slate-900/80 backdrop-blur-md rounded-3xl border-2 border-slate-800 shadow-2xl p-5 sm:p-7 relative overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                
                <!-- KOLOM KIRI (7 SPAN): KODE PIN, ALAMAT WEB & TOMBOL SALIN LINK -->
                <div class="lg:col-span-7 space-y-4 sm:space-y-5">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-bold uppercase tracking-wider mb-2">
                            <i data-lucide="smartphone" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Langkah Murid Bergabung (Tanpa Login)</span>
                        </div>
                        <h2 class="text-xl sm:text-2xl font-black text-white">
                            Buka di Browser HP: <span class="text-brand-yellow underline decoration-brand-yellow/50 underline-offset-4">{{ request()->getHttpHost() }}/join</span>
                        </h2>
                    </div>

                    <!-- KOTAK PIN RAKSASA -->
                    <div class="p-4 sm:p-5 bg-slate-950/90 rounded-2xl border-2 border-emerald-500/40 shadow-inner flex flex-col sm:flex-row items-center justify-between gap-4 group">
                        <div class="text-center sm:text-left">
                            <span class="text-[10px] sm:text-xs uppercase tracking-widest text-slate-400 font-extrabold block">KODE PIN PERMAINAN</span>
                            @php
                                $rawPin = (string) $session->room_code;
                                $displayPin = strlen($rawPin) === 6 ? substr($rawPin, 0, 3) . ' ' . substr($rawPin, 3) : $rawPin;
                            @endphp
                            <span id="lobbyPinDisplay" class="font-mono text-4xl sm:text-6xl font-black text-white tracking-[0.18em] select-all cursor-pointer group-hover:text-emerald-300 transition-colors" title="Klik untuk salin PIN">
                                {{ $displayPin }}
                            </span>
                        </div>

                        <button type="button" id="btnCopyPin" class="min-h-[44px] px-4 py-2 bg-slate-800 hover:bg-slate-700 text-emerald-400 text-xs font-extrabold rounded-xl transition-all border border-slate-700 flex items-center gap-1.5 shadow-sm active:scale-95" title="Salin Kode PIN ke Clipboard">
                            <i data-lucide="copy" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span id="copyPinText">Salin PIN</span>
                        </button>
                    </div>

                    <!-- ACTION BAR: SALIN LINK & PERBESAR QR -->
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <!-- 1. Tombol Salin Link (Permintaan Spesifik User) -->
                        <button type="button" id="btnCopyJoinLink" class="min-h-[46px] px-5 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold rounded-2xl transition-transform active:scale-95 shadow-lg shadow-emerald-900/30 inline-flex items-center gap-2 group">
                            <i data-lucide="link" class="w-4 h-4 group-hover:rotate-45 transition-transform" aria-hidden="true"></i>
                            <span id="copyLinkBtnText">Salin Link Bergabung</span>
                        </button>

                        <!-- 2. Tombol Perbesar Barcode / QR -->
                        <button type="button" id="btnEnlargeQr" class="min-h-[46px] px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs sm:text-sm font-bold rounded-2xl transition-colors border border-slate-700 inline-flex items-center gap-2 shadow-sm">
                            <i data-lucide="maximize-2" class="w-4 h-4 text-brand-yellow" aria-hidden="true"></i>
                            <span>Perbesar Barcode</span>
                        </button>

                        <div class="text-[11px] text-slate-400 hidden xl:flex items-center gap-1">
                            <i data-lucide="info" class="w-3.5 h-3.5 text-slate-500" aria-hidden="true"></i>
                            <span>Kirim link via WhatsApp grup atau Google Classroom</span>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN (5 SPAN): SCAN BARCODE / QR CODE (Permintaan Spesifik User) -->
                <div class="lg:col-span-5 flex flex-col items-center justify-center p-5 bg-slate-950/70 rounded-2xl border border-slate-800 text-center space-y-3">
                    <div class="relative group cursor-pointer" id="qrContainer" title="Klik untuk memperbesar tampilan Barcode">
                        <!-- Frame Putih QR High Contrast -->
                        <div class="w-44 h-44 sm:w-52 sm:h-52 bg-white p-3 rounded-2xl shadow-xl flex items-center justify-center ring-4 ring-emerald-500/20 group-hover:ring-emerald-500/50 transition-all">
                            <!-- Image QR Code API -->
                            @php
                                $qrApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&margin=8&data=' . urlencode($joinUrl);
                            @endphp
                            <img 
                                src="{{ $qrApiUrl }}" 
                                alt="Barcode QR Code Kuis SMP" 
                                id="qrCodeImage"
                                class="w-full h-full object-contain rounded-lg"
                                onerror="this.style.display='none'; document.getElementById('qrcodeFallback').classList.remove('hidden');"
                            >
                            <!-- Canvas Fallback via qrcode.js -->
                            <div id="qrcodeFallback" class="hidden w-full h-full flex items-center justify-center"></div>
                        </div>

                        <!-- Hover Badge Zoom -->
                        <span class="absolute bottom-2 right-2 px-2 py-1 rounded-md bg-slate-900/90 text-white text-[10px] font-bold flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none shadow">
                            <i data-lucide="zoom-in" class="w-3 h-3 text-emerald-400" aria-hidden="true"></i>
                            Perbesar
                        </span>
                    </div>

                    <div class="space-y-0.5">
                        <span class="text-xs font-black text-white flex items-center justify-center gap-1.5">
                            <i data-lucide="camera" class="w-3.5 h-3.5 text-emerald-400" aria-hidden="true"></i>
                            Scan Barcode Menggunakan Kamera HP
                        </span>
                        <p class="text-[11px] text-slate-400 max-w-xs">
                            Murid cukup mengarahkan kamera HP ke barcode untuk otomatis masuk ke ruang kuis.
                        </p>
                    </div>
                </div>

            </div>
        </div>

        <!-- =================================================================== -->
        <!-- 3. LIVE PARTICIPANTS BOARD: DAFTAR SISWA & FITUR KELUARKAN PEMAIN  -->
        <!-- =================================================================== -->
        <div class="w-full bg-slate-900/60 backdrop-blur-md rounded-3xl border border-slate-800/90 p-5 sm:p-6 space-y-4">
            
            <!-- Header Moderasi & Search Input -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center font-bold">
                        <i data-lucide="users" class="w-4 h-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-black text-white flex items-center gap-2">
                            <span>Siswa Yang Sudah Masuk di Ruangan</span>
                            <span class="text-xs font-bold text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded-full border border-rose-500/20" id="liveCountLabel">
                                {{ $participants->count() }}
                            </span>
                        </h3>
                        <p class="text-[11px] text-slate-400">
                            Guru dapat mengeluarkan siswa jika menggunakan nama samaran atau nama yang tidak sopan.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <!-- Toggle View: Grid Siswa, Per Kelompok, Per Arena, & Papan Peringkat / Nilai -->
                    <div id="groupViewToggleWrapper" class="inline-flex items-center p-1 bg-slate-950 rounded-xl border border-slate-800">
                        <button type="button" id="btnViewAllGrid" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $session->status === 'playing' ? 'text-slate-400 hover:text-white' : 'bg-slate-800 text-white' }} transition-all shadow-xs" title="Tampilkan Semua Siswa">
                            Grid Siswa
                        </button>
                        <button type="button" id="btnViewArenas" class="{{ ($session->settings['sub_rooms_enabled'] ?? false) ? '' : 'hidden' }} px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all flex items-center gap-1" title="Tampilkan Kolom Per Sub-Arena">
                            <span>🏟️ Per Arena</span>
                        </button>
                        <button type="button" id="btnViewGroupColumns" class="hidden px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all" title="Tampilkan Kolom Per Kelompok">
                            Per Kelompok
                        </button>
                        <button type="button" id="btnViewLeaderboard" class="px-3 py-1.5 rounded-lg text-xs font-bold {{ $session->status === 'playing' ? 'bg-amber-500 text-slate-950 font-black' : 'text-slate-400 hover:text-white' }} transition-all flex items-center gap-1" title="Tampilkan Papan Peringkat & Nilai">
                            <span>🏆 Papan Peringkat</span>
                        </button>
                    </div>

                    <!-- Input Pencarian Siswa (Untuk Kelas Besar 30+ Siswa) -->
                    <div class="relative w-full sm:w-56">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true"></i>
                        <input 
                            type="text" 
                            id="searchParticipantInput" 
                            placeholder="Cari nama siswa..." 
                            class="w-full pl-9 pr-3 py-1.5 bg-slate-950 border border-slate-800 rounded-xl text-xs font-semibold text-slate-200 outline-none focus:border-brand-emerald focus:ring-1 focus:ring-brand-emerald transition-all"
                        >
                    </div>
                </div>
            </div>

            <!-- BANNER SUDDEN DEATH / GRAND FINAL BATTLE -->
            <div id="suddenDeathBanner" class="hidden mx-2 mb-4 p-4 rounded-2xl bg-gradient-to-r from-amber-950/80 via-slate-900 to-amber-950/80 border-2 border-amber-500/60 shadow-xl text-amber-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-300 flex items-center justify-center shrink-0 animate-pulse">
                        <i data-lucide="swords" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black uppercase tracking-wider text-amber-400 px-2 py-0.5 rounded-md bg-amber-500/20 border border-amber-400/30">
                                ⚡ Mode Sudden Death / Grand Final
                            </span>
                            <span id="suddenDeathStatusBadge" class="text-[11px] font-bold text-slate-300">Skor Seri Terdeteksi</span>
                        </div>
                        <p id="suddenDeathDesc" class="text-xs text-slate-300 mt-1 leading-snug">
                            Peringkat teratas memiliki skor kembar atau juara arena siap diadu. Anda dapat mengadu finalis dalam duel penentu 1 soal!
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" id="btnTriggerSuddenDeath" class="px-4 py-2 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 font-black text-xs rounded-xl shadow-md transition-all active:scale-95 flex items-center gap-1.5">
                        <i data-lucide="flame" class="w-4 h-4 text-slate-950"></i>
                        <span>Mulai Duel Penentu</span>
                    </button>
                    <button type="button" id="btnCancelSuddenDeath" class="hidden px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs rounded-xl border border-slate-700 transition-all">
                        Batalkan
                    </button>
                </div>
            </div>

            <!-- CONTAINER KOLOM SUB-ARENA (Sub-Rooms) -->
            <div id="arenaColumnsContainer" class="hidden grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4 p-2 min-h-[180px] max-h-[460px] overflow-y-auto">
                <!-- Diisi dinamis oleh JavaScript -->
            </div>

            <!-- GRID KARTU SISWA (DILENGKAPI TOMBOL KELUARKAN PEMAIN) -->
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 xl:grid-cols-10 gap-3.5 min-h-[180px] max-h-[460px] overflow-y-auto p-2 {{ $session->status === 'playing' ? 'hidden' : '' }}" id="participantGrid">
                
                @forelse($participants as $stu)
                    <div class="participant-card pop-in p-3 bg-slate-950/90 border border-slate-800 hover:border-emerald-500/50 rounded-2xl flex flex-col items-center justify-between text-center shadow-md group transition-all relative overflow-hidden" data-id="{{ $stu->id }}" data-name="{{ strtolower($stu->student_name) }}">
                        
                        <!-- TOMBOL KELUARKAN PEMAIN (Pojok Kanan Atas) -->
                        <button 
                            type="button" 
                            class="btnKickParticipant absolute top-2 right-2 w-7 h-7 rounded-lg bg-slate-900/90 hover:bg-rose-600 text-slate-400 hover:text-white transition-all opacity-0 group-hover:opacity-100 flex items-center justify-center border border-slate-800 hover:border-rose-500 shadow-sm z-10 active:scale-90"
                            data-id="{{ $stu->id }}"
                            data-name="{{ $stu->student_name }}"
                            title="Keluarkan {{ $stu->student_name }} dari sesi"
                        >
                            <i data-lucide="user-x" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        </button>

                        <!-- Foto Avatar Besar di Atas -->
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-slate-900 border-2 border-slate-800 group-hover:border-emerald-500/50 group-hover:scale-105 transition-all overflow-hidden flex items-center justify-center shadow-md mb-2 shrink-0">
                            @php
                                $rawAvatar = $stu->avatar ?? 'avatar_cowo_1';
                                $avatarFile = str_ends_with($rawAvatar, '.png') ? $rawAvatar : $rawAvatar . '.png';
                                $avatarPath = 'avatars/' . $avatarFile;
                            @endphp
                            @if(file_exists(public_path($avatarPath)))
                                <img src="{{ asset($avatarPath) }}" alt="{{ $rawAvatar }}" class="w-full h-full object-cover">
                            @elseif(str_contains($stu->avatar ?? '', 'char_'))
                                <span class="text-3xl">🎓</span>
                            @elseif($stu->avatar)
                                <span class="text-3xl">{{ $stu->avatar }}</span>
                            @else
                                <img src="{{ asset('avatars/avatar_cowo_1.png') }}" alt="Avatar" class="w-full h-full object-cover">
                            @endif
                        </div>

                        <!-- Info Nama Siswa & Status di Bawah -->
                        <div class="w-full truncate px-0.5">
                            <span class="block text-xs sm:text-sm font-black text-white truncate max-w-full" title="{{ $stu->student_name }}">
                                {{ $stu->student_name }}
                            </span>
                            <div class="flex items-center justify-center gap-1.5 mt-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                <span class="text-[10px] text-emerald-400 font-semibold">Siap</span>
                                @if($stu->team)
                                    <span class="text-[9px] text-blue-400 font-bold bg-blue-500/10 px-1 rounded">T{{ $stu->team }}</span>
                                @endif
                                @if(!empty($stu->score))
                                    <span class="text-[9px] text-amber-300 font-extrabold bg-amber-500/15 px-1.5 py-0.5 rounded border border-amber-500/30">
                                        ⭐ {{ $stu->score }} Pts
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <!-- Empty State: Menunggu Siswa Pertama -->
                    <div id="emptyStateParticipants" class="col-span-full py-12 text-center space-y-3">
                        <div class="w-14 h-14 bg-slate-900 rounded-2xl flex items-center justify-center mx-auto text-slate-500 border border-slate-800">
                            <i data-lucide="loader-2" class="w-6 h-6 animate-spin text-emerald-400" aria-hidden="true"></i>
                        </div>
                        <h4 class="text-sm font-extrabold text-slate-200">Menunggu Siswa Pertama Bergabung...</h4>
                        <p class="text-xs text-slate-400 max-w-sm mx-auto">
                            Minta siswa membuka <span class="text-brand-yellow font-bold">{{ request()->getHttpHost() }}/join</span> atau scan barcode di atas melalui kamera ponsel mereka.
                        </p>
                    </div>
                @endforelse

            </div>

            <!-- GRID TAMPILAN PER KELOMPOK (BENTO COLUMNS) -->
            <div id="groupColumnsGrid" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 p-2 min-h-[180px] max-h-[460px] overflow-y-auto"></div>

            <!-- TAMPILAN 3: PAPAN PERINGKAT & NILAI REAL-TIME (LIVE LEADERBOARD) -->
            <div id="lobbyLeaderboardView" class="{{ $session->status === 'playing' ? '' : 'hidden' }} space-y-4">
                <!-- Podium Top 3 -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 max-w-3xl mx-auto pt-1" id="lobbyLbPodium">
                    <!-- Podium 2 -->
                    <div class="p-3.5 rounded-2xl bg-slate-950/80 border-2 border-slate-700/80 text-center flex flex-col items-center justify-center relative overflow-hidden order-2 sm:order-1">
                        <span class="text-2xl mb-0.5">🥈</span>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Peringkat 2</span>
                        <h4 class="text-xs sm:text-sm font-black text-white mt-1 truncate max-w-full" id="lobbyPodium2Name">-</h4>
                        <span class="text-base font-black text-slate-300 mt-0.5" id="lobbyPodium2Score">0 Pts</span>
                    </div>
                    <!-- Podium 1 -->
                    <div class="p-4 rounded-3xl bg-gradient-to-b from-amber-500/20 via-slate-950/90 to-slate-950 border-2 border-amber-400 text-center flex flex-col items-center justify-center relative overflow-hidden order-1 sm:order-2 shadow-xl shadow-amber-500/10 -translate-y-1">
                        <span class="text-3xl mb-0.5">👑</span>
                        <span class="text-[10px] font-extrabold text-amber-400 uppercase tracking-wider">Juara 1</span>
                        <h4 class="text-sm sm:text-base font-black text-white mt-1 truncate max-w-full" id="lobbyPodium1Name">-</h4>
                        <span class="text-xl font-black text-brand-yellow mt-0.5" id="lobbyPodium1Score">0 Pts</span>
                    </div>
                    <!-- Podium 3 -->
                    <div class="p-3.5 rounded-2xl bg-slate-950/80 border-2 border-orange-500/40 text-center flex flex-col items-center justify-center relative overflow-hidden order-3">
                        <span class="text-2xl mb-0.5">🥉</span>
                        <span class="text-[10px] font-bold text-orange-400 uppercase tracking-wider">Peringkat 3</span>
                        <h4 class="text-xs sm:text-sm font-black text-white mt-1 truncate max-w-full" id="lobbyPodium3Name">-</h4>
                        <span class="text-base font-black text-orange-300 mt-0.5" id="lobbyPodium3Score">0 Pts</span>
                    </div>
                </div>

                <!-- Leaderboard Table -->
                <div class="bg-slate-950/80 rounded-2xl border border-slate-800 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="bg-slate-900/90 text-slate-400 uppercase text-[10px] sm:text-[11px] font-black border-b border-slate-800">
                                <tr>
                                    <th class="py-2.5 px-4 w-16 text-center">Rank</th>
                                    <th class="py-2.5 px-4">Nama Siswa</th>
                                    <th class="py-2.5 px-4 w-28 text-center">Arena / Tim</th>
                                    <th class="py-2.5 px-4 w-28 text-center">Waktu Jawab</th>
                                    <th class="py-2.5 px-4 w-32 text-right">Nilai / Skor</th>
                                    <th class="py-2.5 px-4 w-24 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="lobbyLbTableBody" class="divide-y divide-slate-800/60 font-semibold text-slate-200">
                                <tr>
                                    <td colspan="6" class="py-6 text-center text-slate-400 font-bold">
                                        Memuat data nilai & peringkat siswa...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </main>

    <!-- ============================================================ -->
    <!-- 4. BOTTOM HOST CONTROLLER: KUNCI RUANG, MUSIK & MULAI KUIS   -->
    <!-- ============================================================ -->
    <footer class="bg-slate-900/95 backdrop-blur-lg border border-slate-800 rounded-3xl p-3.5 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-4 relative z-20 max-w-6xl mx-auto w-full shadow-2xl">
        
        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-start flex-wrap">
            <!-- Toggle Kunci Ruang -->
            <button type="button" id="btnToggleLock" class="min-h-[46px] px-4 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition-colors inline-flex items-center gap-2 border border-slate-700 active:scale-95">
                <span id="lockIconWrapper"><i data-lucide="{{ $session->is_locked ? 'lock' : 'unlock' }}" id="lockIcon" class="w-4 h-4 {{ $session->is_locked ? 'text-rose-400' : 'text-emerald-400' }}" aria-hidden="true"></i></span>
                <span id="lockText">{{ $session->is_locked ? 'Ruangan Dikunci' : 'Ruangan Terbuka' }}</span>
            </button>

            <!-- Toggle Musik Ambience -->
            <button type="button" id="btnToggleMusic" class="min-h-[46px] px-4 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition-colors inline-flex items-center gap-2 border border-slate-700 active:scale-95">
                <span id="musicIconWrapper"><i data-lucide="volume-2" id="musicIcon" class="w-4 h-4 text-amber-400" aria-hidden="true"></i></span>
                <span id="musicText">Musik Lobi</span>
            </button>

            <!-- Tombol Atur Kelompok Game -->
            <button type="button" id="btnOpenGroupModal" class="min-h-[46px] px-4 py-2 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold text-xs transition-transform active:scale-95 inline-flex items-center gap-2 border border-blue-400/30 shadow-md shadow-blue-900/30">
                <i data-lucide="users-round" class="w-4 h-4 text-blue-200" aria-hidden="true"></i>
                <span id="groupBtnLabel">Atur Kelompok</span>
                <span id="groupBtnBadge" class="hidden px-2 py-0.5 rounded-full text-[10px] font-black bg-white/20 text-white">
                    4 Tim
                </span>
            </button>

            <!-- Tombol Atur Sub-Arena (Otomatis Dihitung dari Murid di Lobi Guru) -->
            <button type="button" id="btnOpenArenaModal" class="min-h-[46px] px-4 py-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs transition-transform active:scale-95 inline-flex items-center gap-2 border border-emerald-400/30 shadow-md shadow-emerald-900/30">
                <i data-lucide="layout-grid" class="w-4 h-4 text-emerald-200" aria-hidden="true"></i>
                <span>Atur Sub-Arena</span>
                <span id="arenaBtnBadge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-white/20 text-white">
                    Auto: {{ ($session->settings['sub_rooms_enabled'] ?? false) ? (($session->settings['sub_rooms_count'] ?? 1) . ' Arena') : '1 Arena' }}
                </span>
            </button>
        </div>

        <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
            <!-- Tombol Batal Sesi -->
            <form action="{{ route('session.close', ['room_code' => $session->room_code]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan dan menutup sesi ini?');" class="inline">
                @csrf
                <button type="submit" class="min-h-[48px] px-4 py-2.5 rounded-2xl bg-slate-800/80 hover:bg-rose-500/20 hover:text-rose-400 text-slate-400 font-bold text-xs transition-colors inline-flex items-center justify-center border border-slate-800">
                    Tutup Sesi
                </button>
            </form>

            <!-- Tombol Mulai Kuis Utama / Masuk ke Game jika Sedang Berlangsung -->
            @if($session->status === 'playing')
                <a href="{{ route('game.play', ['room_code' => $session->room_code]) }}" id="btnStartGame" class="w-full sm:w-auto min-h-[50px] px-8 py-3 bg-gradient-to-r from-amber-400 to-yellow-500 hover:from-amber-300 hover:to-yellow-400 text-slate-950 font-black rounded-2xl text-sm sm:text-base transition-transform active:scale-95 shadow-xl shadow-yellow-500/25 inline-flex items-center justify-center gap-2.5 group">
                    <i data-lucide="gamepad-2" class="w-5 h-5 text-slate-950 transition-transform group-hover:scale-110"></i>
                    <span>Masuk ke Game (Host)</span>
                    <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-1"></i>
                </a>
            @else
                <form action="{{ route('session.start', ['room_code' => $session->room_code]) }}" method="POST" id="formStartQuiz" class="flex-1 sm:flex-none">
                    @csrf
                    <button type="submit" id="btnStartGame" class="w-full sm:w-auto min-h-[50px] px-8 py-3 bg-brand-yellow hover:bg-brand-yellowHover text-slate-950 font-black rounded-2xl text-sm sm:text-base transition-transform active:scale-95 shadow-xl shadow-yellow-500/20 inline-flex items-center justify-center gap-2.5 group">
                        <span>Mulai Kuis Sekarang</span>
                        <i data-lucide="play" class="w-4 h-4 fill-slate-950 transition-transform group-hover:translate-x-1" aria-hidden="true"></i>
                    </button>
                </form>
            @endif
        </div>
    </footer>

    <!-- ============================================================== -->
    <!-- 5. MODAL PERBESAR BARCODE / QR CODE (FULLSCREEN LIGHTBOX)       -->
    <!-- ============================================================== -->
    <div id="modalQrEnlarged" class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-xl hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border-2 border-slate-800 rounded-3xl p-6 sm:p-8 max-w-md w-full text-center space-y-5 shadow-2xl relative">
            <button type="button" id="btnCloseQrModal" class="absolute top-4 right-4 w-9 h-9 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-colors">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>

            <div>
                <span class="text-xs font-black uppercase tracking-wider text-emerald-400 block mb-1">
                    Scan Barcode Kamera HP
                </span>
                <h3 class="text-xl font-black text-white">
                    Masuk ke Ruang Kuis
                </h3>
            </div>

            <!-- QR Code Besar -->
            <div class="w-64 h-64 sm:w-72 sm:h-72 bg-white p-4 rounded-3xl mx-auto shadow-2xl flex items-center justify-center ring-4 ring-emerald-500/20">
                <img src="{{ $qrApiUrl }}" alt="Barcode QR Code Kuis" class="w-full h-full object-contain">
            </div>

            <div class="space-y-2">
                <div class="font-mono text-2xl font-black text-brand-yellow tracking-widest">
                    PIN: {{ $displayPin }}
                </div>
                <p class="text-xs text-slate-400">
                    Arahkan kamera HP ke barcode untuk otomatis masuk ke ruang tunggu kuis tanpa perlu login.
                </p>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 6. MODAL KONFIRMASI KELUARKAN PEMAIN                          -->
    <!-- ============================================================== -->
    <div id="modalConfirmKick" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-md hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border-2 border-rose-500/30 rounded-3xl p-6 max-w-sm w-full space-y-4 shadow-2xl relative text-center">
            <div class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-400 flex items-center justify-center mx-auto border border-rose-500/20">
                <i data-lucide="user-x" class="w-6 h-6" aria-hidden="true"></i>
            </div>

            <div>
                <h3 class="text-base font-black text-white">
                    Keluarkan Pemain?
                </h3>
                <p class="text-xs text-slate-300 mt-1">
                    Apakah Anda yakin ingin mengeluarkan <span id="kickTargetName" class="font-bold text-rose-400"></span> dari sesi ini?
                </p>
                <p class="text-[11px] text-slate-500 mt-1">
                    Siswa tersebut akan dikeluarkan dari ruang tunggu dan diminta bergabung kembali menggunakan nama yang pantas.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <button type="button" id="btnCancelKick" class="min-h-[44px] px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold text-xs transition-colors">
                    Batal
                </button>
                <button type="button" id="btnExecuteKick" class="min-h-[44px] px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs transition-transform active:scale-95 shadow-md shadow-rose-900/30">
                    Ya, Keluarkan
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 6B. MODAL ATUR PEMBAGIAN KELOMPOK GAME                         -->
    <!-- ============================================================== -->
    <div id="modalGroupDivision" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border-2 border-slate-800 rounded-3xl p-6 sm:p-7 max-w-xl w-full space-y-5 shadow-2xl relative">
            <button type="button" id="btnCloseGroupModal" class="absolute top-4 right-4 w-9 h-9 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-colors">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>

            <!-- Header Modal -->
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-blue-500/15 text-blue-400 border border-blue-500/30 flex items-center justify-center shrink-0">
                    <i data-lucide="users-round" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-black text-white">
                        Atur Pembagian Kelompok
                    </h3>
                    <p class="text-xs text-slate-400">
                        Bagi siswa ke dalam kelompok sebelum kuis dimulai (Otomatis atau Murid Memilih).
                    </p>
                </div>
            </div>

            <!-- 1. Pilihan Jumlah Kelompok -->
            <div class="space-y-2 text-left bg-slate-950/70 p-4 rounded-2xl border border-slate-800">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-black uppercase tracking-wider text-slate-300">
                        1. Tentukan Jumlah Kelompok
                    </label>
                    <span class="text-xs font-bold text-emerald-400 bg-emerald-500/10 px-2.5 py-0.5 rounded-full border border-emerald-500/20" id="groupModalStudentCount">
                        {{ $participants->count() }} Siswa Terhubung
                    </span>
                </div>

                <div class="grid grid-cols-5 gap-2 pt-1" id="groupCountButtonsContainer">
                    @foreach([2, 3, 4, 5, 6] as $numG)
                        <button type="button" class="btnSelectGroupCount py-2.5 px-2 rounded-xl text-xs font-black border transition-all flex flex-col items-center justify-center gap-1 {{ $numG === 4 ? 'bg-blue-600 border-blue-400 text-white shadow-md' : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-white hover:border-slate-700' }}" data-count="{{ $numG }}">
                            <span class="text-base font-black">{{ $numG }}</span>
                            <span class="text-[10px] font-bold">Tim</span>
                        </button>
                    @endforeach
                </div>

                <!-- Info Perhitungan Adil (Live Fair Distribution Calculator) -->
                <div class="mt-3 p-3 bg-blue-500/10 border border-blue-500/20 rounded-xl text-blue-300 text-xs flex items-start gap-2">
                    <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 text-blue-400"></i>
                    <p id="fairCalculationSummary" class="leading-relaxed">
                        Menghitung pembagian kapasitas adil...
                    </p>
                </div>
            </div>

            <!-- 2. Pilihan 2 Aturan Pembagian Kelompok -->
            <div class="space-y-2 text-left">
                <label class="text-xs font-black uppercase tracking-wider text-slate-300 block">
                    2. Pilih Aturan Pembagian Tim
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Aturan 1: Acak Otomatis -->
                    <button type="button" id="btnActionRandomGroups" class="p-4 rounded-2xl border-2 border-slate-800 hover:border-emerald-500/60 bg-slate-950 hover:bg-emerald-950/20 text-left transition-all group flex flex-col justify-between min-h-[130px]">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-8 h-8 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center font-bold text-base">
                                    🎲
                                </span>
                                <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    Otomatis
                                </span>
                            </div>
                            <h4 class="text-sm font-black text-white group-hover:text-emerald-300 transition-colors">
                                Acak Otomatis
                            </h4>
                            <p class="text-[11px] text-slate-400 mt-1 leading-snug">
                                Sistem langsung mengacak seluruh siswa ke kelompok secara adil & seimbang.
                            </p>
                        </div>
                        <span class="text-xs font-extrabold text-emerald-400 mt-2 inline-flex items-center gap-1 group-hover:translate-x-1 transition-transform">
                            Acak Sekarang &rarr;
                        </span>
                    </button>

                    <!-- Aturan 2: Murid Memilih Sendiri -->
                    <button type="button" id="btnActionEnableChoice" class="p-4 rounded-2xl border-2 border-slate-800 hover:border-blue-500/60 bg-slate-950 hover:bg-blue-950/20 text-left transition-all group flex flex-col justify-between min-h-[130px]">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="w-8 h-8 rounded-xl bg-blue-500/15 text-blue-400 flex items-center justify-center font-bold text-base">
                                    🙋
                                </span>
                                <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-500/10 text-blue-400 border border-blue-500/20">
                                    Batas Kuota Adil
                                </span>
                            </div>
                            <h4 class="text-sm font-black text-white group-hover:text-blue-300 transition-colors">
                                Murid Pilih Sendiri
                            </h4>
                            <p class="text-[11px] text-slate-400 mt-1 leading-snug">
                                Murid memilih kelompok di HP. Kelompok yang penuh otomatis terkunci agar merata.
                            </p>
                        </div>
                        <span class="text-xs font-extrabold text-blue-400 mt-2 inline-flex items-center gap-1 group-hover:translate-x-1 transition-transform">
                            Buka Pilihan Siswa &rarr;
                        </span>
                    </button>
                </div>
            </div>

            <!-- Footer: Reset Kelompok -->
            <div class="pt-3 border-t border-slate-800 flex items-center justify-between">
                <button type="button" id="btnResetGroups" class="text-xs font-bold text-rose-400 hover:text-rose-300 transition-colors inline-flex items-center gap-1.5 p-2 rounded-xl hover:bg-rose-500/10">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset / Batal Kelompok</span>
                </button>

                <button type="button" id="btnCancelGroupModal" class="min-h-[40px] px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 6C. MODAL PINDAHKAN SISWA KE KELOMPOK LAIN                     -->
    <!-- ============================================================== -->
    <div id="modalMoveParticipant" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border-2 border-slate-800 rounded-3xl p-6 max-w-sm w-full space-y-4 shadow-2xl relative text-left">
            <div class="flex items-center justify-between pb-2 border-b border-slate-800">
                <h4 class="text-sm font-black text-white flex items-center gap-2">
                    <i data-lucide="arrow-left-right" class="w-4 h-4 text-blue-400"></i>
                    <span>Pindahkan Kelompok</span>
                </h4>
                <button type="button" id="btnCloseMoveModal" class="w-7 h-7 rounded-lg bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            </div>
            <p class="text-xs text-slate-300">
                Pindahkan <strong id="moveTargetName" class="text-white"></strong> ke kelompok:
            </p>
            <div class="grid grid-cols-2 gap-2" id="moveGroupOptionsGrid">
                <!-- Pilihan tim diinjeksikan via JS -->
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 6D. MODAL PEMBAGIAN SUB-ARENA (OTOMATIS BERDASARKAN ISI LOBI)   -->
    <!-- ============================================================== -->
    <div id="modalArenaDivision" class="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-md hidden flex items-center justify-center p-4">
        <div class="bg-slate-900 border-2 border-slate-800 rounded-3xl p-6 sm:p-7 max-w-lg w-full space-y-5 shadow-2xl relative">
            <button type="button" id="btnCloseArenaModal" class="absolute top-4 right-4 w-9 h-9 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-colors">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>

            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-xs font-black uppercase tracking-wider text-emerald-400">
                        Atasi Layar Padat
                    </span>
                    <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-slate-800 text-slate-300 font-bold" id="arenaModalStudentCount">
                        {{ $participants->count() }} Murid Terhubung
                    </span>
                </div>
                <h3 class="text-lg sm:text-xl font-black text-white">
                    Pembagian Sub-Arena (Sub-Rooms)
                </h3>
                <p class="text-xs text-slate-400 mt-1">
                    Semua murid tetap memakai <strong>1 PIN yang sama</strong> dan leaderboard terpadu di proyektor. Arena dipecah otomatis agar karakter siswa tidak bertumpuk di layar game.
                </p>
            </div>

            <!-- Rekomendasi Otomatis Box -->
            <div class="p-3.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-xs text-slate-300 space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-white flex items-center gap-1.5">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5 text-amber-400"></i>
                        <span>Hitungan Otomatis Lobi:</span>
                    </span>
                    <span id="arenaAutoRecommendationText" class="font-mono font-black text-emerald-400">
                        {{ App\Http\Controllers\SessionController::calculateAutoArenasCount($participants->count()) }} Arena
                    </span>
                </div>
                <p class="text-[11px] text-slate-400" id="arenaAutoDetailText">
                    Dihitung otomatis dari {{ $participants->count() }} murid yang ada di lobi saat ini.
                </p>
            </div>

            <!-- Pilihan Pembagian Arena -->
            <div class="space-y-2">
                <label class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pilih Pembagian Arena:</label>
                <div class="grid grid-cols-2 gap-2" id="arenaOptionsGrid">
                    <button type="button" class="btnArenaOption p-3 rounded-xl border-2 border-emerald-500 bg-emerald-500/15 text-left transition-all cursor-pointer" data-arena-mode="auto" data-arena-count="0">
                        <div class="flex items-center justify-between mb-0.5">
                            <span class="text-xs font-black text-white">⚡ Otomatis</span>
                            <span class="text-[9px] font-bold text-amber-400 bg-amber-400/20 px-1.5 py-0.2 rounded">Saran</span>
                        </div>
                        <span class="text-[10px] text-slate-300 block">Sesuai isi lobi</span>
                    </button>
                    <button type="button" class="btnArenaOption p-3 rounded-xl border border-slate-700 bg-slate-800/80 text-left transition-all hover:border-slate-600 cursor-pointer" data-arena-mode="manual" data-arena-count="1">
                        <span class="text-xs font-black text-white block mb-0.5">1 Arena</span>
                        <span class="text-[10px] text-slate-400 block">Semua 1 Layar</span>
                    </button>
                    <button type="button" class="btnArenaOption p-3 rounded-xl border border-slate-700 bg-slate-800/80 text-left transition-all hover:border-slate-600 cursor-pointer" data-arena-mode="manual" data-arena-count="2">
                        <span class="text-xs font-black text-white block mb-0.5">2 Arena</span>
                        <span class="text-[10px] text-slate-400 block">&plusmn; 15 Murid / Room</span>
                    </button>
                    <button type="button" class="btnArenaOption p-3 rounded-xl border border-slate-700 bg-slate-800/80 text-left transition-all hover:border-slate-600 cursor-pointer" data-arena-mode="manual" data-arena-count="3">
                        <span class="text-xs font-black text-white block mb-0.5">3 Arena</span>
                        <span class="text-[10px] text-slate-400 block">&plusmn; 10 Murid / Room</span>
                    </button>
                    <button type="button" class="btnArenaOption p-3 rounded-xl border border-slate-700 bg-slate-800/80 text-left transition-all hover:border-slate-600 cursor-pointer col-span-2" data-arena-mode="manual" data-arena-count="4">
                        <span class="text-xs font-black text-white block mb-0.5">4 Arena</span>
                        <span class="text-[10px] text-slate-400 block">&plusmn; 7-8 Murid / Room (Untuk kelas 35+ siswa)</span>
                    </button>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-800">
                <button type="button" id="btnCancelArenaModal" class="px-4 py-2 rounded-xl border border-slate-700 text-xs font-bold text-slate-400 hover:text-white transition-colors cursor-pointer">
                    Tutup
                </button>
                <button type="button" id="btnApplyArenaDivision" class="px-5 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-black shadow-md transition-all active:scale-95 inline-flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Terapkan Pembagian</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- 7. FLOATING TOAST NOTIFICATION CONTAINER                       -->
    <!-- ============================================================== -->
    <div id="toastContainer" class="fixed top-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <!-- ============================================================== -->
    <!-- 8. PURE VANILLA JS ENGINE                                       -->
    <!-- ============================================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Helper Anti-XSS: sanitasi string sebelum disisipkan ke DOM innerHTML
            const escapeHtml = str => String(str || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            if (typeof lucide !== 'undefined') lucide.createIcons();

            // Variabel Data Sesi
            const roomCode = "{{ $session->room_code }}";
            const joinUrl = "{{ $joinUrl }}";
            const rawPin = "{{ $session->room_code }}";
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const participantsUrl = "{{ route('session.participants', ['room_code' => $session->room_code]) }}";
            const kickUrl = "{{ route('session.participants.kick', ['room_code' => $session->room_code]) }}";
            const toggleLockUrl = "{{ route('session.toggle_lock', ['room_code' => $session->room_code]) }}";
            const randomGroupsUrl = "{{ route('session.groups.random', ['room_code' => $session->room_code]) }}";
            const enableChoiceUrl = "{{ route('session.groups.enable_choice', ['room_code' => $session->room_code]) }}";
            const moveParticipantUrl = "{{ route('session.groups.move_participant', ['room_code' => $session->room_code]) }}";
            const resetGroupsUrl = "{{ route('session.groups.reset', ['room_code' => $session->room_code]) }}";
            const triggerSuddenDeathUrl = "{{ route('session.sudden_death.trigger', ['room_code' => $session->room_code]) }}";
            const cancelSuddenDeathUrl = "{{ route('session.sudden_death.cancel', ['room_code' => $session->room_code]) }}";
            const balanceArenasUrl = "{{ route('session.arenas.balance', ['room_code' => $session->room_code]) }}";

            // Elemen DOM
            const participantGrid = document.getElementById('participantGrid');
            const groupColumnsGrid = document.getElementById('groupColumnsGrid');
            const arenaColumnsContainer = document.getElementById('arenaColumnsContainer');
            const lobbyLeaderboardView = document.getElementById('lobbyLeaderboardView');
            const groupViewToggleWrapper = document.getElementById('groupViewToggleWrapper');
            const btnViewAllGrid = document.getElementById('btnViewAllGrid');
            const btnViewArenas = document.getElementById('btnViewArenas');
            const btnViewGroupColumns = document.getElementById('btnViewGroupColumns');
            const btnViewLeaderboard = document.getElementById('btnViewLeaderboard');
            const suddenDeathBanner = document.getElementById('suddenDeathBanner');
            const btnTriggerSuddenDeath = document.getElementById('btnTriggerSuddenDeath');
            const btnCancelSuddenDeath = document.getElementById('btnCancelSuddenDeath');
            const suddenDeathStatusBadge = document.getElementById('suddenDeathStatusBadge');
            const suddenDeathDesc = document.getElementById('suddenDeathDesc');
            const studentCountBadge = document.getElementById('studentCountBadge');
            const liveCountLabel = document.getElementById('liveCountLabel');
            const searchInput = document.getElementById('searchParticipantInput');

            // Elemen Modal Sub-Arena
            const modalArenaDivision = document.getElementById('modalArenaDivision');
            const btnOpenArenaModal = document.getElementById('btnOpenArenaModal');
            const btnCloseArenaModal = document.getElementById('btnCloseArenaModal');
            const btnCancelArenaModal = document.getElementById('btnCancelArenaModal');
            const btnApplyArenaDivision = document.getElementById('btnApplyArenaDivision');
            const arenaBtnBadge = document.getElementById('arenaBtnBadge');
            const arenaModalStudentCount = document.getElementById('arenaModalStudentCount');
            const arenaAutoRecommendationText = document.getElementById('arenaAutoRecommendationText');
            const arenaAutoDetailText = document.getElementById('arenaAutoDetailText');
            let selectedArenaMode = 'auto';
            let selectedArenaCount = 0;
            let autoArenasCount = {{ App\Http\Controllers\SessionController::calculateAutoArenasCount($participants->count()) }};
            let isAutoArena = @json((bool) ($session->settings['auto_arena'] ?? true));
            let subRoomsCount = @json((int) ($session->settings['sub_rooms_count'] ?? 1));

            let studentCount = {{ $participants->count() }};
            let pendingKickId = null;
            let pendingKickName = '';

            // Group & Sub-Rooms State
            let currentGroupDivision = @json($session->settings['group_division'] ?? null);
            let selectedGroupCount = currentGroupDivision ? (currentGroupDivision.group_count || 4) : 4;
            let currentViewMode = "{{ $session->status }}" === 'playing' ? 'leaderboard' : 'all';
            let moveTargetParticipantId = null;
            let cachedParticipants = [];
            let cachedArenas = {};
            let subRoomsEnabled = @json((bool) ($session->settings['sub_rooms_enabled'] ?? false));

            // Setup QRCode.js Fallback
            if (typeof QRCode !== 'undefined' && document.getElementById('qrcodeFallback')) {
                new QRCode(document.getElementById('qrcodeFallback'), {
                    text: joinUrl,
                    width: 200,
                    height: 200,
                    colorDark : "#020617",
                    colorLight : "#ffffff",
                    correctLevel : QRCode.CorrectLevel.M
                });
            }

            // Toast Notifier Helper
            function showToast(message, type = 'info') {
                const toastContainer = document.getElementById('toastContainer');
                if (!toastContainer) return;

                const toast = document.createElement('div');
                toast.className = `pop-in pointer-events-auto px-4 py-3 rounded-2xl border text-xs font-bold shadow-xl flex items-center gap-2.5 max-w-sm ${
                    type === 'success' 
                        ? 'bg-slate-900 border-emerald-500/40 text-emerald-400' 
                        : type === 'error'
                        ? 'bg-slate-900 border-rose-500/40 text-rose-400'
                        : 'bg-slate-900 border-slate-700 text-slate-200'
                }`;

                const icon = type === 'success' ? 'circle-check' : type === 'error' ? 'triangle-alert' : 'info';
                toast.innerHTML = `<i data-lucide="${icon}" class="w-4 h-4 shrink-0"></i><span>${message}</span>`;
                toastContainer.appendChild(toast);
                if (typeof lucide !== 'undefined') lucide.createIcons();

                setTimeout(() => {
                    toast.classList.add('fade-out');
                    setTimeout(() => toast.remove(), 350);
                }, 3000);
            }

            // Universal Clipboard Copy (Kompatibel HTTP Laragon & HTTPS)
            async function copyToClipboard(text) {
                if (navigator.clipboard && window.isSecureContext) {
                    try {
                        await navigator.clipboard.writeText(text);
                        return true;
                    } catch (e) {
                        // Lanjut ke fallback
                    }
                }

                try {
                    const textArea = document.createElement('textarea');
                    textArea.value = text;
                    textArea.style.position = 'fixed';
                    textArea.style.top = '-9999px';
                    textArea.style.left = '-9999px';
                    textArea.setAttribute('readonly', '');
                    document.body.appendChild(textArea);
                    textArea.focus();
                    textArea.select();
                    const successful = document.execCommand('copy');
                    document.body.removeChild(textArea);
                    if (successful) return true;
                } catch (err) {
                    console.error('execCommand copy error:', err);
                }

                // Fallback terakhir prompt
                try {
                    window.prompt('Salin teks berikut (Ctrl+C / Cmd+C lalu Enter):', text);
                    return true;
                } catch (e) {
                    return false;
                }
            }

            // 1. SALIN LINK BERGABUNG (Permintaan Spesifik User)
            const btnCopyJoinLink = document.getElementById('btnCopyJoinLink');
            const copyLinkBtnText = document.getElementById('copyLinkBtnText');

            btnCopyJoinLink?.addEventListener('click', async () => {
                const ok = await copyToClipboard(joinUrl);
                if (ok) {
                    copyLinkBtnText.textContent = '✓ Link Berhasil Disalin!';
                    btnCopyJoinLink.classList.remove('bg-brand-emerald');
                    btnCopyJoinLink.classList.add('bg-emerald-600');
                    showToast('Link kuis berhasil disalin ke clipboard! Bagikan ke grup kelas.', 'success');

                    setTimeout(() => {
                        copyLinkBtnText.textContent = 'Salin Link Bergabung';
                        btnCopyJoinLink.classList.remove('bg-emerald-600');
                        btnCopyJoinLink.classList.add('bg-brand-emerald');
                    }, 2500);
                } else {
                    showToast('Gagal menyalin link kuis.', 'error');
                }
            });

            // 2. SALIN KODE PIN (Tombol & Klik Angka PIN Langsung)
            const btnCopyPin = document.getElementById('btnCopyPin');
            const copyPinText = document.getElementById('copyPinText');
            const lobbyPinDisplay = document.getElementById('lobbyPinDisplay');

            async function handleCopyPin() {
                const ok = await copyToClipboard(rawPin);
                if (ok) {
                    if (copyPinText) copyPinText.textContent = '✓ Tersalin';
                    showToast(`PIN ${rawPin} berhasil disalin ke clipboard!`, 'success');
                    setTimeout(() => {
                        if (copyPinText) copyPinText.textContent = 'Salin PIN';
                    }, 2000);
                } else {
                    showToast('Gagal menyalin PIN', 'error');
                }
            }

            btnCopyPin?.addEventListener('click', handleCopyPin);
            lobbyPinDisplay?.addEventListener('click', handleCopyPin);

            // 2. MODAL PERBESAR QR CODE
            const modalQrEnlarged = document.getElementById('modalQrEnlarged');
            const btnEnlargeQr = document.getElementById('btnEnlargeQr');
            const qrContainer = document.getElementById('qrContainer');
            const btnCloseQrModal = document.getElementById('btnCloseQrModal');

            function openQrModal() {
                modalQrEnlarged?.classList.remove('hidden');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
            function closeQrModal() {
                modalQrEnlarged?.classList.add('hidden');
            }

            btnEnlargeQr?.addEventListener('click', openQrModal);
            qrContainer?.addEventListener('click', openQrModal);
            btnCloseQrModal?.addEventListener('click', closeQrModal);
            modalQrEnlarged?.addEventListener('click', (e) => {
                if (e.target === modalQrEnlarged) closeQrModal();
            });

            // 3. FITUR KELUARKAN PEMAIN (Permintaan Spesifik User)
            const modalConfirmKick = document.getElementById('modalConfirmKick');
            const kickTargetName = document.getElementById('kickTargetName');
            const btnCancelKick = document.getElementById('btnCancelKick');
            const btnExecuteKick = document.getElementById('btnExecuteKick');

            function attachKickEvents() {
                document.querySelectorAll('.btnKickParticipant').forEach(btn => {
                    btn.onclick = (e) => {
                        e.stopPropagation();
                        pendingKickId = btn.getAttribute('data-id');
                        pendingKickName = btn.getAttribute('data-name');
                        
                        if (kickTargetName) kickTargetName.textContent = `"${pendingKickName}"`;
                        modalConfirmKick?.classList.remove('hidden');
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    };
                });
            }

            attachKickEvents();

            btnCancelKick?.addEventListener('click', () => {
                modalConfirmKick?.classList.add('hidden');
                pendingKickId = null;
            });

            btnExecuteKick?.addEventListener('click', async () => {
                if (!pendingKickId) return;

                const targetId = pendingKickId;
                const targetName = pendingKickName;
                modalConfirmKick?.classList.add('hidden');

                try {
                    const response = await fetch(kickUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ participant_id: targetId })
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        // Animasi keluarkan kartu
                        const card = document.querySelector(`.participant-card[data-id="${targetId}"]`);
                        if (card) {
                            card.classList.add('fade-out');
                            setTimeout(() => card.remove(), 300);
                        }

                        // Update counter
                        studentCount = Math.max(0, (data.remaining_count !== undefined ? data.remaining_count : studentCount - 1));
                        updateCounterDisplay(studentCount);
                        showToast(`Pemain "${targetName}" berhasil dikeluarkan dari ruangan.`, 'success');
                    } else {
                        throw new Error(data.message || 'Gagal mengeluarkan pemain.');
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    pendingKickId = null;
                }
            });

            function updateCounterDisplay(count) {
                if (studentCountBadge) studentCountBadge.textContent = `${count} Siswa Bergabung`;
                if (liveCountLabel) liveCountLabel.textContent = `${count}`;
            }

            // 4. FILTER PENCARIAN SISWA
            searchInput?.addEventListener('input', () => {
                const query = searchInput.value.toLowerCase().trim();
                document.querySelectorAll('.participant-card').forEach(card => {
                    const name = card.getAttribute('data-name') || '';
                    if (name.includes(query)) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });

            // 5. LIVE POLLING DATA PESERTA (Sinkronisasi Otomatis Layar Proyektor)
            async function pollParticipants() {
                try {
                    const res = await fetch(participantsUrl, { credentials: 'same-origin' });
                    if (!res.ok) return;

                    const json = await res.json();
                    if (!json.success || !Array.isArray(json.data)) return;

                    cachedParticipants = json.data;
                    currentGroupDivision = json.group_division || null;
                    if (json.sub_rooms_enabled !== undefined) {
                        subRoomsEnabled = Boolean(json.sub_rooms_enabled);
                    }
                    if (json.sub_rooms_count !== undefined) {
                        subRoomsCount = parseInt(json.sub_rooms_count) || 1;
                    }
                    if (json.auto_arenas_count !== undefined) {
                        autoArenasCount = parseInt(json.auto_arenas_count) || 1;
                    }
                    if (json.auto_arena_enabled !== undefined) {
                        isAutoArena = Boolean(json.auto_arena_enabled);
                    }
                    if (json.arenas) {
                        cachedArenas = json.arenas;
                    }

                    // Perbarui badge tombol dan ringkasan modal arena
                    if (arenaBtnBadge) {
                        arenaBtnBadge.textContent = isAutoArena 
                            ? `Auto: ${autoArenasCount} Arena` 
                            : `${subRoomsCount || 1} Arena`;
                    }
                    if (arenaModalStudentCount) {
                        arenaModalStudentCount.textContent = `${json.data.length} Murid Terhubung`;
                    }
                    if (arenaAutoRecommendationText) {
                        const perArena = Math.ceil(json.data.length / Math.max(1, autoArenasCount));
                        arenaAutoRecommendationText.textContent = `${autoArenasCount} Arena (±${perArena} Murid / Room)`;
                    }
                    if (arenaAutoDetailText) {
                        arenaAutoDetailText.textContent = `Dihitung otomatis dari ${json.data.length} murid yang ada di lobi saat ini.`;
                    }

                    // Tampilkan / Sembunyikan Tombol Sub-Arena di view toggler
                    if (subRoomsEnabled && btnViewArenas) {
                        btnViewArenas.classList.remove('hidden');
                    } else if (btnViewArenas) {
                        btnViewArenas.classList.add('hidden');
                        if (currentViewMode === 'arenas') {
                            currentViewMode = 'all';
                        }
                    }

                    // Tampilkan / Sembunyikan Banner Sudden Death
                    if (json.sudden_death && json.sudden_death.is_active && json.sudden_death.status === 'active') {
                        suddenDeathBanner?.classList.remove('hidden');
                        if (suddenDeathStatusBadge) {
                            suddenDeathStatusBadge.textContent = '⚡ DUEL BERLANGSUNG';
                            suddenDeathStatusBadge.className = 'text-[11px] font-black uppercase text-amber-300 bg-amber-500/30 px-2 py-0.5 rounded border border-amber-400';
                        }
                        if (suddenDeathDesc) {
                            const candNames = (json.data || []).filter(p => (json.sudden_death.candidates || []).includes(p.id)).map(p => escapeHtml(p.student_name)).join(' VS ');
                            suddenDeathDesc.innerHTML = `Duel penentu 1 soal sedang berlangsung untuk finalis: <strong class="text-white">${candNames || 'Kandidat Seri'}</strong>. Siswa pertama yang menjawab benar keluar sebagai Juara Mutlak!`;
                        }
                        btnTriggerSuddenDeath?.classList.add('hidden');
                        btnCancelSuddenDeath?.classList.remove('hidden');
                    } else if (json.sudden_death && json.sudden_death.winner_id) {
                        suddenDeathBanner?.classList.remove('hidden');
                        if (suddenDeathStatusBadge) {
                            suddenDeathStatusBadge.textContent = '🏆 JUARA DITEMUKAN';
                            suddenDeathStatusBadge.className = 'text-[11px] font-black uppercase text-emerald-300 bg-emerald-500/30 px-2 py-0.5 rounded border border-emerald-400';
                        }
                        if (suddenDeathDesc) {
                            suddenDeathDesc.innerHTML = `Selamat kepada <strong class="text-emerald-300 text-sm">${escapeHtml(json.sudden_death.winner_name || 'Pemenang')}</strong> yang telah memenangkan duel penentu Sudden Death!`;
                        }
                        btnTriggerSuddenDeath?.classList.add('hidden');
                        btnCancelSuddenDeath?.classList.remove('hidden');
                    } else if (json.has_top_tie) {
                        suddenDeathBanner?.classList.remove('hidden');
                        if (suddenDeathStatusBadge) {
                            suddenDeathStatusBadge.textContent = 'Skor Puncak Seri';
                            suddenDeathStatusBadge.className = 'text-[11px] font-bold text-amber-300';
                        }
                        if (suddenDeathDesc) {
                            suddenDeathDesc.textContent = 'Terdeteksi skor kembar di peringkat teratas. Anda dapat mengadu finalis dalam duel penentu 1 soal!';
                        }
                        btnTriggerSuddenDeath?.classList.remove('hidden');
                        btnCancelSuddenDeath?.classList.add('hidden');
                    } else {
                        suddenDeathBanner?.classList.add('hidden');
                    }

                    const currentIds = new Set(Array.from(document.querySelectorAll('.participant-card')).map(c => c.getAttribute('data-id')));
                    const incomingIds = new Set(json.data.map(p => String(p.id)));

                    // Hapus kartu yang sudah tidak ada di database (misal di-kick)
                    document.querySelectorAll('.participant-card').forEach(card => {
                        const id = card.getAttribute('data-id');
                        if (!incomingIds.has(id)) {
                            card.remove();
                        }
                    });

                    // Hapus empty state jika ada siswa
                    const emptyState = document.getElementById('emptyStateParticipants');
                    if (json.data.length > 0 && emptyState) {
                        emptyState.remove();
                    }

                    // Render atau perbarui kartu siswa
                    json.data.forEach(p => {
                        const strId = String(p.id);
                        const rawAvatar = p.avatar || 'avatar_cowo_1';
                        const fileName = rawAvatar.endsWith('.png') ? rawAvatar : (rawAvatar + '.png');
                        let avatarMarkup = `<img src="/avatars/${fileName}" alt="Avatar" class="w-full h-full object-cover">`;
                        if (rawAvatar.includes('char_')) {
                            avatarMarkup = `<span class="text-3xl">🎓</span>`;
                        }

                        // Badge kelompok dengan warna identitas
                        let teamBadge = '';
                        if (p.team && groupPalette[p.team]) {
                            const pal = groupPalette[p.team];
                            teamBadge = `<button type="button" class="btnOpenMoveModal mt-1 text-[10px] font-black px-2 py-0.5 rounded-full border ${pal.badge} inline-flex items-center gap-1 active:scale-95 transition-transform" data-id="${p.id}" data-name="${escapeHtml(p.student_name)}" data-team="${p.team}" title="Klik untuk memindahkan kelompok">${pal.label}</button>`;
                        } else if (p.team) {
                            teamBadge = `<button type="button" class="btnOpenMoveModal mt-1 text-[9px] text-blue-400 font-bold bg-blue-500/10 px-1.5 py-0.5 rounded border border-blue-500/20" data-id="${p.id}" data-name="${escapeHtml(p.student_name)}" data-team="${p.team}">T${p.team}</button>`;
                        }

                        let arenaBadge = '';
                        if (subRoomsEnabled && p.arena_id) {
                            arenaBadge = `<span class="text-[9px] text-cyan-300 font-extrabold bg-cyan-500/15 px-1.5 py-0.5 rounded border border-cyan-500/30">🏟️ Arena ${p.arena_id}</span>`;
                        }

                        if (!currentIds.has(strId)) {
                            const newCard = document.createElement('div');
                            newCard.className = 'participant-card pop-in p-3 bg-slate-950/90 border border-slate-800 hover:border-emerald-500/50 rounded-2xl flex flex-col items-center justify-between text-center shadow-md group transition-all relative overflow-hidden';
                            newCard.setAttribute('data-id', p.id);
                            newCard.setAttribute('data-name', (p.student_name || '').toLowerCase());
                            newCard.setAttribute('data-team', p.team || '');

                            const safeStudentName = escapeHtml(p.student_name || 'Murid');

                            newCard.innerHTML = `
                                <button 
                                    type="button" 
                                    class="btnKickParticipant absolute top-2 right-2 w-7 h-7 rounded-lg bg-slate-900/90 hover:bg-rose-600 text-slate-400 hover:text-white transition-all opacity-0 group-hover:opacity-100 flex items-center justify-center border border-slate-800 hover:border-rose-500 shadow-sm z-10 active:scale-90"
                                    data-id="${p.id}"
                                    data-name="${safeStudentName}"
                                    title="Keluarkan ${safeStudentName} dari sesi"
                                >
                                    <i data-lucide="user-x" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                </button>
                                <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-slate-900 border-2 border-slate-800 group-hover:border-emerald-500/50 group-hover:scale-105 transition-all overflow-hidden flex items-center justify-center shadow-md mb-2 shrink-0">
                                    ${avatarMarkup}
                                </div>
                                <div class="w-full truncate px-0.5">
                                    <span class="block text-xs sm:text-sm font-black text-white truncate max-w-full" title="${safeStudentName}">
                                        ${safeStudentName}
                                    </span>
                                    <div class="flex flex-col items-center justify-center gap-0.5 mt-1">
                                        <div class="flex items-center gap-1.5 flex-wrap justify-center">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                            <span class="text-[10px] text-emerald-400 font-semibold">Siap</span>
                                            ${Number(p.score) > 0 ? `<span class="text-[9px] text-amber-300 font-extrabold bg-amber-500/15 px-1.5 py-0.5 rounded border border-amber-500/30">⭐ ${p.score} Pts</span>` : ''}
                                            ${arenaBadge}
                                        </div>
                                        <div class="team-badge-slot">${teamBadge}</div>
                                    </div>
                                </div>
                            `;

                            participantGrid.appendChild(newCard);
                        } else {
                            // Update existing card data-team and badge
                            const existingCard = document.querySelector(`.participant-card[data-id="${strId}"]`);
                            if (existingCard) {
                                existingCard.setAttribute('data-team', p.team || '');
                                const slot = existingCard.querySelector('.team-badge-slot');
                                if (slot) {
                                    slot.innerHTML = teamBadge;
                                }
                            }
                        }
                    });

                    studentCount = json.count !== undefined ? json.count : json.data.length;
                    updateCounterDisplay(studentCount);
                    attachKickEvents();
                    attachMoveEvents();

                    // Update UI Kelompok & Leaderboard
                    renderGroupUIState();
                    renderLobbyLeaderboard(cachedParticipants);

                    if (typeof lucide !== 'undefined') lucide.createIcons();

                } catch (err) {
                    console.warn("Polling peserta gagal:", err);
                }
            }

            const pollInterval = setInterval(pollParticipants, 2500);
            window.addEventListener('beforeunload', () => clearInterval(pollInterval));

            // ==============================================================
            // 5B. GROUP MANAGEMENT UI & LOGIC
            // ==============================================================
            const groupPalette = {
                1: { name: 'Kelompok 1 (Merah)', label: 'Kelompok 1', colorName: 'Merah', color: 'rose', hex: '#f43f5e', border: 'border-rose-500/40', text: 'text-rose-400', badge: 'bg-rose-500/15 text-rose-300 border-rose-500/30' },
                2: { name: 'Kelompok 2 (Biru)', label: 'Kelompok 2', colorName: 'Biru', color: 'sky', hex: '#0ea5e9', border: 'border-sky-500/40', text: 'text-sky-400', badge: 'bg-sky-500/15 text-sky-300 border-sky-500/30' },
                3: { name: 'Kelompok 3 (Hijau)', label: 'Kelompok 3', colorName: 'Hijau', color: 'emerald', hex: '#10b981', border: 'border-emerald-500/40', text: 'text-emerald-400', badge: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' },
                4: { name: 'Kelompok 4 (Kuning)', label: 'Kelompok 4', colorName: 'Kuning', color: 'amber', hex: '#f59e0b', border: 'border-amber-500/40', text: 'text-amber-400', badge: 'bg-amber-500/15 text-amber-300 border-amber-500/30' },
                5: { name: 'Kelompok 5 (Ungu)', label: 'Kelompok 5', colorName: 'Ungu', color: 'purple', hex: '#8b5cf6', border: 'border-purple-500/40', text: 'text-purple-400', badge: 'bg-purple-500/15 text-purple-300 border-purple-500/30' },
                6: { name: 'Kelompok 6 (Oranye)', label: 'Kelompok 6', colorName: 'Oranye', color: 'orange', hex: '#f97316', border: 'border-orange-500/40', text: 'text-orange-400', badge: 'bg-orange-500/15 text-orange-300 border-orange-500/30' },
                7: { name: 'Kelompok 7 (Teal)', label: 'Kelompok 7', colorName: 'Teal', color: 'teal', hex: '#14b8a6', border: 'border-teal-500/40', text: 'text-teal-400', badge: 'bg-teal-500/15 text-teal-300 border-teal-500/30' },
                8: { name: 'Kelompok 8 (Pink)', label: 'Kelompok 8', colorName: 'Pink', color: 'pink', hex: '#ec4899', border: 'border-pink-500/40', text: 'text-pink-400', badge: 'bg-pink-500/15 text-pink-300 border-pink-500/30' },
            };

            const modalGroupDivision = document.getElementById('modalGroupDivision');
            const btnOpenGroupModal = document.getElementById('btnOpenGroupModal');
            const btnCloseGroupModal = document.getElementById('btnCloseGroupModal');
            const btnCancelGroupModal = document.getElementById('btnCancelGroupModal');
            const groupModalStudentCount = document.getElementById('groupModalStudentCount');
            const fairCalculationSummary = document.getElementById('fairCalculationSummary');
            const btnActionRandomGroups = document.getElementById('btnActionRandomGroups');
            const btnActionEnableChoice = document.getElementById('btnActionEnableChoice');
            const btnResetGroups = document.getElementById('btnResetGroups');
            const groupBtnBadge = document.getElementById('groupBtnBadge');

            const modalMoveParticipant = document.getElementById('modalMoveParticipant');
            const btnCloseMoveModal = document.getElementById('btnCloseMoveModal');
            const moveTargetName = document.getElementById('moveTargetName');
            const moveGroupOptionsGrid = document.getElementById('moveGroupOptionsGrid');

            // Kalkulator Kuota Adil di Modal
            function updateFairCalculationSummary() {
                const total = studentCount;
                const k = selectedGroupCount;
                if (groupModalStudentCount) {
                    groupModalStudentCount.textContent = `${total} Siswa Terhubung`;
                }
                if (k < 1) return;
                const base = Math.floor(total / k);
                const rem = total % k;

                let text = '';
                if (total === 0) {
                    text = `Belum ada siswa di ruangan. Begitu siswa masuk, sistem akan membagi ke dalam <strong>${k} kelompok</strong> secara adil.`;
                } else if (rem === 0) {
                    text = `Total <strong>${total} siswa</strong> dibagi <strong>${k} kelompok</strong>: Setiap kelompok berisi tepat <strong>${base} siswa</strong> (Adil & Merata).`;
                } else {
                    const higherCount = rem;
                    const lowerCount = k - rem;
                    text = `Total <strong>${total} siswa</strong> dibagi <strong>${k} kelompok</strong> (Ganjil/Menyesuaikan): <strong>${higherCount} kelompok isi ${base + 1} siswa</strong>, dan <strong>${lowerCount} kelompok isi ${base} siswa</strong> (Selisih hanya 1 siswa).`;
                }
                if (fairCalculationSummary) fairCalculationSummary.innerHTML = text;
            }

            // Buka Modal Kelompok
            btnOpenGroupModal?.addEventListener('click', () => {
                modalGroupDivision?.classList.remove('hidden');
                updateFairCalculationSummary();
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });

            btnCloseGroupModal?.addEventListener('click', () => modalGroupDivision?.classList.add('hidden'));
            btnCancelGroupModal?.addEventListener('click', () => modalGroupDivision?.classList.add('hidden'));

            // Pilih Jumlah Kelompok (2, 3, 4, 5, 6)
            document.querySelectorAll('.btnSelectGroupCount').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.btnSelectGroupCount').forEach(b => {
                        b.classList.remove('bg-blue-600', 'border-blue-400', 'text-white', 'shadow-md');
                        b.classList.add('bg-slate-900', 'border-slate-800', 'text-slate-400');
                    });
                    btn.classList.add('bg-blue-600', 'border-blue-400', 'text-white', 'shadow-md');
                    btn.classList.remove('bg-slate-900', 'border-slate-800', 'text-slate-400');

                    selectedGroupCount = parseInt(btn.getAttribute('data-count')) || 4;
                    updateFairCalculationSummary();
                });
            });

            // Eksekusi Aturan 1: Acak Otomatis
            btnActionRandomGroups?.addEventListener('click', async () => {
                if (studentCount === 0) {
                    showToast('Belum ada siswa yang masuk ke ruangan lobi.', 'error');
                    return;
                }

                btnActionRandomGroups.disabled = true;
                const prevHtml = btnActionRandomGroups.innerHTML;
                btnActionRandomGroups.innerHTML = '<span class="text-xs font-bold text-emerald-400 animate-pulse">Mengacak kelompok...</span>';

                try {
                    const res = await fetch(randomGroupsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ group_count: selectedGroupCount })
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        currentGroupDivision = json.group_division;
                        modalGroupDivision?.classList.add('hidden');
                        showToast(json.message, 'success');
                        await pollParticipants();
                    } else {
                        throw new Error(json.message || 'Gagal mengacak kelompok.');
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    btnActionRandomGroups.disabled = false;
                    btnActionRandomGroups.innerHTML = prevHtml;
                }
            });

            // Eksekusi Aturan 2: Buka Pemilihan untuk Murid
            btnActionEnableChoice?.addEventListener('click', async () => {
                btnActionEnableChoice.disabled = true;
                const prevHtml = btnActionEnableChoice.innerHTML;
                btnActionEnableChoice.innerHTML = '<span class="text-xs font-bold text-blue-400 animate-pulse">Membuka pilihan siswa...</span>';

                try {
                    const res = await fetch(enableChoiceUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ group_count: selectedGroupCount })
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        currentGroupDivision = json.group_division;
                        modalGroupDivision?.classList.add('hidden');
                        showToast(json.message, 'success');
                        await pollParticipants();
                    } else {
                        throw new Error(json.message || 'Gagal membuka pilihan kelompok.');
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    btnActionEnableChoice.disabled = false;
                    btnActionEnableChoice.innerHTML = prevHtml;
                }
            });

            // Reset Kelompok
            btnResetGroups?.addEventListener('click', async () => {
                if (!confirm('Apakah Anda yakin ingin mereset pembagian kelompok kembali ke mode individu?')) {
                    return;
                }

                try {
                    const res = await fetch(resetGroupsUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        currentGroupDivision = null;
                        modalGroupDivision?.classList.add('hidden');
                        showToast(json.message, 'info');
                        await pollParticipants();
                    }
                } catch (err) {
                    showToast('Gagal mereset kelompok.', 'error');
                }
            });

            // ==============================================================
            // 5C. SUB-ARENA (SUB-ROOMS) UI & LOGIC (OTOMATIS BERDASARKAN LOBI)
            // ==============================================================
            function updateArenaModalOptionsUI() {
                document.querySelectorAll('.btnArenaOption').forEach(btn => {
                    const mode = btn.getAttribute('data-arena-mode');
                    const count = parseInt(btn.getAttribute('data-arena-count'));
                    const isSelected = (selectedArenaMode === 'auto' && mode === 'auto') ||
                                       (selectedArenaMode === 'manual' && mode === 'manual' && selectedArenaCount === count);

                    if (isSelected) {
                        btn.className = 'btnArenaOption p-3 rounded-xl border-2 border-emerald-500 bg-emerald-500/15 text-left transition-all cursor-pointer shadow-sm' + (count === 4 ? ' col-span-2' : '');
                    } else {
                        btn.className = 'btnArenaOption p-3 rounded-xl border border-slate-700 bg-slate-800/80 text-left transition-all hover:border-slate-600 cursor-pointer' + (count === 4 ? ' col-span-2' : '');
                    }
                });
            }

            btnOpenArenaModal?.addEventListener('click', () => {
                selectedArenaMode = isAutoArena ? 'auto' : 'manual';
                selectedArenaCount = isAutoArena ? 0 : subRoomsCount;
                updateArenaModalOptionsUI();
                modalArenaDivision?.classList.remove('hidden');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });

            btnCloseArenaModal?.addEventListener('click', () => modalArenaDivision?.classList.add('hidden'));
            btnCancelArenaModal?.addEventListener('click', () => modalArenaDivision?.classList.add('hidden'));

            document.querySelectorAll('.btnArenaOption').forEach(btn => {
                btn.addEventListener('click', () => {
                    selectedArenaMode = btn.getAttribute('data-arena-mode');
                    selectedArenaCount = parseInt(btn.getAttribute('data-arena-count'));
                    updateArenaModalOptionsUI();
                });
            });

            btnApplyArenaDivision?.addEventListener('click', async () => {
                btnApplyArenaDivision.disabled = true;
                btnApplyArenaDivision.classList.add('opacity-70');

                try {
                    const res = await fetch(balanceArenasUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            mode: selectedArenaMode,
                            arenas_count: selectedArenaCount
                        })
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        modalArenaDivision?.classList.add('hidden');
                        showToast(json.message, 'success');
                        await pollParticipants();
                    } else {
                        throw new Error(json.message || 'Gagal menerapkan pembagian arena.');
                    }
                } catch (err) {
                    showToast(err.message, 'error');
                } finally {
                    btnApplyArenaDivision.disabled = false;
                    btnApplyArenaDivision.classList.remove('opacity-70');
                }
            });

            // Update Status Badge & View Switcher
            function renderGroupUIState() {
                const isActive = currentGroupDivision && currentGroupDivision.is_active;
                if (isActive) {
                    groupViewToggleWrapper?.classList.remove('hidden');
                    groupViewToggleWrapper?.classList.add('inline-flex');
                    btnViewGroupColumns?.classList.remove('hidden');
                    if (groupBtnBadge) {
                        groupBtnBadge.classList.remove('hidden');
                        const modeLabel = currentGroupDivision.mode === 'random' ? 'Acak' : 'Pilihan';
                        groupBtnBadge.textContent = `${currentGroupDivision.group_count} Tim (${modeLabel})`;
                    }
                } else {
                    btnViewGroupColumns?.classList.add('hidden');
                    if (groupBtnBadge) {
                        groupBtnBadge.classList.add('hidden');
                    }
                    if (currentViewMode === 'columns') {
                        currentViewMode = 'all';
                    }
                }

                if (subRoomsEnabled && btnViewArenas) {
                    btnViewArenas.classList.remove('hidden');
                } else if (btnViewArenas) {
                    btnViewArenas.classList.add('hidden');
                    if (currentViewMode === 'arenas') {
                        currentViewMode = 'all';
                    }
                }

                // Sembunyikan semua tampilan terlebih dahulu
                participantGrid?.classList.add('hidden');
                groupColumnsGrid?.classList.add('hidden');
                arenaColumnsContainer?.classList.add('hidden');
                lobbyLeaderboardView?.classList.add('hidden');

                if (currentViewMode === 'leaderboard') {
                    lobbyLeaderboardView?.classList.remove('hidden');
                    renderLobbyLeaderboard(cachedParticipants);
                } else if (currentViewMode === 'arenas') {
                    arenaColumnsContainer?.classList.remove('hidden');
                    renderArenaColumns(cachedArenas);
                } else if (isActive && currentViewMode === 'columns') {
                    groupColumnsGrid?.classList.remove('hidden');
                    renderGroupColumns();
                } else {
                    participantGrid?.classList.remove('hidden');
                }
            }

            // View Toggle Click Handlers
            btnViewAllGrid?.addEventListener('click', () => {
                currentViewMode = 'all';
                btnViewAllGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white shadow-xs transition-all';
                if (btnViewArenas) btnViewArenas.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all flex items-center gap-1';
                if (btnViewGroupColumns) btnViewGroupColumns.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all';
                if (btnViewLeaderboard) btnViewLeaderboard.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all flex items-center gap-1';
                renderGroupUIState();
            });

            btnViewArenas?.addEventListener('click', () => {
                currentViewMode = 'arenas';
                btnViewArenas.className = 'px-3 py-1.5 rounded-lg text-xs font-black bg-cyan-600 text-white shadow-xs transition-all flex items-center gap-1';
                if (btnViewAllGrid) btnViewAllGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all';
                if (btnViewGroupColumns) btnViewGroupColumns.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all';
                if (btnViewLeaderboard) btnViewLeaderboard.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all flex items-center gap-1';
                renderGroupUIState();
            });

            btnViewGroupColumns?.addEventListener('click', () => {
                currentViewMode = 'columns';
                btnViewGroupColumns.className = 'px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white shadow-xs transition-all';
                if (btnViewArenas) btnViewArenas.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all flex items-center gap-1';
                if (btnViewAllGrid) btnViewAllGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all';
                if (btnViewLeaderboard) btnViewLeaderboard.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all flex items-center gap-1';
                renderGroupUIState();
            });

            btnViewLeaderboard?.addEventListener('click', () => {
                currentViewMode = 'leaderboard';
                btnViewLeaderboard.className = 'px-3 py-1.5 rounded-lg text-xs font-black bg-amber-500 text-slate-950 shadow-xs transition-all flex items-center gap-1';
                if (btnViewArenas) btnViewArenas.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all flex items-center gap-1';
                if (btnViewAllGrid) btnViewAllGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all';
                if (btnViewGroupColumns) btnViewGroupColumns.className = 'px-3 py-1.5 rounded-lg text-xs font-bold text-slate-400 hover:text-white transition-all';
                renderGroupUIState();
            });

            // Sudden Death Button Handlers
            btnTriggerSuddenDeath?.addEventListener('click', async () => {
                if (!confirm('Mulai duel penentu Sudden Death (1 Soal) untuk pemegang skor kembar teratas?')) return;
                try {
                    const res = await fetch(triggerSuddenDeathUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const json = await res.json();
                    if (res.ok && json.success) {
                        showToast(json.message, 'success');
                        await pollParticipants();
                    } else {
                        showToast(json.message || 'Gagal memulai Sudden Death', 'error');
                    }
                } catch (err) {
                    showToast('Koneksi bermasalah', 'error');
                }
            });

            btnCancelSuddenDeath?.addEventListener('click', async () => {
                if (!confirm('Batalkan duel penentu Sudden Death?')) return;
                try {
                    const res = await fetch(cancelSuddenDeathUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const json = await res.json();
                    if (res.ok && json.success) {
                        showToast(json.message, 'info');
                        await pollParticipants();
                    } else {
                        showToast(json.message || 'Gagal membatalkan Sudden Death', 'error');
                    }
                } catch (err) {
                    showToast('Koneksi bermasalah', 'error');
                }
            });

            // Render Bento Columns per Sub-Arena
            function renderArenaColumns(arenas) {
                if (!arenaColumnsContainer) return;
                const arenaKeys = Object.keys(arenas || {});
                if (arenaKeys.length === 0) {
                    arenaColumnsContainer.innerHTML = `<div class="col-span-full py-8 text-center text-slate-500 text-xs">Belum ada peserta yang terbagi ke sub-arena.</div>`;
                    return;
                }

                const arenaColors = {
                    1: { border: 'border-cyan-500/40', bg: 'bg-cyan-500/10', text: 'text-cyan-400', badge: 'bg-cyan-500/20 text-cyan-300' },
                    2: { border: 'border-indigo-500/40', bg: 'bg-indigo-500/10', text: 'text-indigo-400', badge: 'bg-indigo-500/20 text-indigo-300' },
                    3: { border: 'border-emerald-500/40', bg: 'bg-emerald-500/10', text: 'text-emerald-400', badge: 'bg-emerald-500/20 text-emerald-300' },
                    4: { border: 'border-amber-500/40', bg: 'bg-amber-500/10', text: 'text-amber-400', badge: 'bg-amber-500/20 text-amber-300' },
                };

                let html = '';
                arenaKeys.forEach(k => {
                    const arenaNum = parseInt(k);
                    const arenaData = arenas[k] || {};
                    const members = Array.isArray(arenaData) ? arenaData : (arenaData.participants || arenaData.members || []);
                    const theme = arenaColors[arenaNum] || arenaColors[1];

                    let membersListHtml = '';
                    if (members.length === 0) {
                        membersListHtml = `<div class="py-6 text-center text-slate-600 text-xs">Belum ada murid di arena ini</div>`;
                    } else {
                        membersListHtml = `<div class="space-y-2 max-h-72 overflow-y-auto pr-1">` + members.map((m, idx) => {
                            const isLeader = idx === 0 && Number(m.score) > 0;
                            const rawAv = m.avatar || 'avatar_cowo_1';
                            const fName = rawAv.endsWith('.png') ? rawAv : (rawAv + '.png');
                            return `
                                <div class="flex items-center justify-between p-2 rounded-xl bg-slate-900 border ${isLeader ? 'border-amber-400/50 bg-amber-950/20' : 'border-slate-800/80'}">
                                    <div class="flex items-center gap-2 truncate">
                                        <span class="w-5 text-center text-xs font-mono font-bold ${isLeader ? 'text-amber-400' : 'text-slate-500'}">#${idx + 1}</span>
                                        <div class="w-7 h-7 rounded-lg bg-slate-800 overflow-hidden shrink-0 flex items-center justify-center">
                                            <img src="/avatars/${fName}" alt="Avatar" class="w-full h-full object-cover">
                                        </div>
                                        <span class="text-xs font-bold text-white truncate max-w-[100px]">${escapeHtml(m.student_name)}</span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="text-[10px] font-mono text-slate-400">${Number(m.total_time || 0).toFixed(1)}s</span>
                                        <span class="text-xs font-black text-amber-400">${Number(m.score || 0)} Pts</span>
                                        ${isLeader ? '<span title="Pemimpin Arena" class="text-xs">👑</span>' : ''}
                                    </div>
                                </div>
                            `;
                        }).join('') + `</div>`;
                    }

                    html += `
                        <div class="p-4 rounded-3xl bg-slate-950/90 border-2 ${theme.border} flex flex-col justify-between shadow-xl">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between pb-2.5 border-b border-slate-800/80">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg ${theme.bg} ${theme.text} flex items-center justify-center font-black text-xs">
                                            ${arenaNum}
                                        </div>
                                        <h4 class="text-xs sm:text-sm font-black text-white">Sub-Arena ${arenaNum}</h4>
                                    </div>
                                    <span class="text-[11px] font-mono font-black px-2 py-0.5 rounded-full ${theme.badge}">
                                        ${members.length} Siswa
                                    </span>
                                </div>
                                ${membersListHtml}
                            </div>
                        </div>
                    `;
                });

                arenaColumnsContainer.innerHTML = html;
            }

            // Render Papan Peringkat / Nilai Siswa (Live Leaderboard)
            function renderLobbyLeaderboard(participants) {
                if (!participants) return;
                const sorted = [...participants].sort((a, b) => {
                    const diff = (Number(b.score) || 0) - (Number(a.score) || 0);
                    if (diff !== 0) return diff;
                    return (Number(a.total_time) || 0) - (Number(b.total_time) || 0);
                });

                const p1 = sorted[0];
                const p2 = sorted[1];
                const p3 = sorted[2];

                const p1Name = document.getElementById('lobbyPodium1Name');
                const p1Score = document.getElementById('lobbyPodium1Score');
                const p2Name = document.getElementById('lobbyPodium2Name');
                const p2Score = document.getElementById('lobbyPodium2Score');
                const p3Name = document.getElementById('lobbyPodium3Name');
                const p3Score = document.getElementById('lobbyPodium3Score');

                if (p1Name) p1Name.textContent = p1 ? p1.student_name : '-';
                if (p1Score) p1Score.textContent = p1 ? `${Number(p1.score) || 0} Pts` : '0 Pts';
                if (p2Name) p2Name.textContent = p2 ? p2.student_name : '-';
                if (p2Score) p2Score.textContent = p2 ? `${Number(p2.score) || 0} Pts` : '0 Pts';
                if (p3Name) p3Name.textContent = p3 ? p3.student_name : '-';
                if (p3Score) p3Score.textContent = p3 ? `${Number(p3.score) || 0} Pts` : '0 Pts';

                const tbody = document.getElementById('lobbyLbTableBody');
                if (!tbody) return;

                if (sorted.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="6" class="py-8 text-center text-slate-400 font-bold">Belum ada siswa yang bergabung di ruangan ini.</td></tr>`;
                    return;
                }

                tbody.innerHTML = sorted.map((s, idx) => {
                    const rank = idx + 1;
                    const rankBadge = rank === 1 ? '🥇 #1' : (rank === 2 ? '🥈 #2' : (rank === 3 ? '🥉 #3' : `#${rank}`));
                    const rankClass = rank === 1 ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' : (rank === 2 ? 'bg-slate-300/20 text-slate-200 border-slate-400/40' : (rank === 3 ? 'bg-orange-500/20 text-orange-300 border-orange-500/40' : 'bg-slate-800 text-slate-400 border-slate-700'));
                    const rawAvatar = s.avatar || 'avatar_cowo_1';
                    const fileName = rawAvatar.endsWith('.png') ? rawAvatar : (rawAvatar + '.png');
                    const teamBadge = s.team ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">Tim ${s.team}</span>` : '';
                    const arenaBadge = subRoomsEnabled ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">🏟️ Arena ${s.arena_id || 1}</span>` : '';

                    return `
                        <tr class="hover:bg-slate-900/60 transition-colors">
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-lg text-xs font-black border ${rankClass}">
                                    ${rankBadge}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-slate-900 border border-slate-800 overflow-hidden flex items-center justify-center shrink-0">
                                        <img src="/avatars/${fileName}" alt="Avatar" class="w-full h-full object-cover" onerror="this.src='/avatars/avatar_cowo_1.png'">
                                    </div>
                                    <span class="font-bold text-white text-xs sm:text-sm">${escapeHtml(s.student_name)}</span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex flex-wrap items-center justify-center gap-1">
                                    ${arenaBadge}
                                    ${teamBadge}
                                    ${!arenaBadge && !teamBadge ? '<span class="text-slate-500 text-xs">-</span>' : ''}
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-mono font-bold text-xs text-slate-300 bg-slate-900/90 px-2 py-1 rounded-lg border border-slate-800">${Number(s.total_time || 0).toFixed(1)}s</span>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <span class="font-mono font-black text-amber-400 text-base">${Number(s.score) || 0}</span>
                                <span class="text-[10px] text-slate-400 font-bold ml-1">Pts</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                    Aktif
                                </span>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            // Render Bento Columns per Kelompok
            function renderGroupColumns() {
                if (!groupColumnsGrid || !currentGroupDivision) return;
                const groups = currentGroupDivision.groups || [];
                const k = currentGroupDivision.group_count || 4;

                let colsHtml = '';
                for (let i = 1; i <= k; i++) {
                    const pal = groupPalette[i] || { name: `Kelompok ${i}`, label: `Kelompok ${i}`, colorName: 'Tim', badge: 'bg-slate-800 text-slate-300 border-slate-700', border: 'border-slate-800' };
                    const members = cachedParticipants.filter(p => parseInt(p.team) === i);
                    const grpInfo = groups.find(g => parseInt(g.id) === i);
                    const maxCap = grpInfo ? grpInfo.max_capacity : Math.ceil(studentCount / k);
                    const isFull = members.length >= maxCap;

                    let membersList = '';
                    if (members.length === 0) {
                        membersList = `<div class="py-8 text-center text-slate-600 text-xs font-semibold">Belum ada anggota</div>`;
                    } else {
                        membersList = `<div class="space-y-2 max-h-80 overflow-y-auto pr-1">` + members.map(m => {
                            const rawAv = m.avatar || 'avatar_cowo_1';
                            const fName = rawAv.endsWith('.png') ? rawAv : (rawAv + '.png');
                            return `
                                <div class="flex items-center justify-between p-2 rounded-xl bg-slate-900 border border-slate-800/80 hover:border-slate-700 group transition-all">
                                    <div class="flex items-center gap-2 truncate">
                                        <div class="w-8 h-8 rounded-lg bg-slate-800 overflow-hidden shrink-0 flex items-center justify-center">
                                            <img src="/avatars/${fName}" alt="Avatar" class="w-full h-full object-cover">
                                        </div>
                                        <span class="text-xs font-bold text-white truncate">${escapeHtml(m.student_name)}</span>
                                    </div>
                                    <button type="button" class="btnOpenMoveModal text-[10px] font-black px-2 py-0.5 rounded-lg bg-slate-800 hover:bg-blue-600 text-slate-400 hover:text-white transition-colors" data-id="${m.id}" data-name="${escapeHtml(m.student_name)}" data-team="${i}" title="Pindahkan ke kelompok lain">
                                        Pindah
                                    </button>
                                </div>
                            `;
                        }).join('') + `</div>`;
                    }

                    colsHtml += `
                        <div class="p-4 rounded-3xl bg-slate-950/90 border-2 ${pal.border} flex flex-col justify-between shadow-xl">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between pb-2.5 border-b border-slate-800/80">
                                    <div class="flex items-center gap-2">
                                        <span class="w-3 h-3 rounded-full" style="background-color: ${pal.hex}"></span>
                                        <h4 class="text-xs sm:text-sm font-black text-white">${pal.name}</h4>
                                    </div>
                                    <span class="text-[11px] font-mono font-black px-2 py-0.5 rounded-full ${isFull ? 'bg-rose-500/15 text-rose-400 border border-rose-500/30' : 'bg-slate-800 text-slate-300 border border-slate-700'}">
                                        ${members.length}/${maxCap} ${isFull ? '(Penuh)' : ''}
                                    </span>
                                </div>
                                ${membersList}
                            </div>
                        </div>
                    `;
                }

                groupColumnsGrid.innerHTML = colsHtml;
                attachMoveEvents();
            }

            // Bind Event Pindah Kelompok
            function attachMoveEvents() {
                document.querySelectorAll('.btnOpenMoveModal').forEach(btn => {
                    btn.onclick = (e) => {
                        e.stopPropagation();
                        moveTargetParticipantId = btn.getAttribute('data-id');
                        const pName = btn.getAttribute('data-name');
                        const currentTeam = parseInt(btn.getAttribute('data-team')) || 0;

                        if (moveTargetName) moveTargetName.textContent = `"${pName}"`;

                        const k = currentGroupDivision ? currentGroupDivision.group_count : 4;
                        let optsHtml = '';
                        for (let t = 1; t <= k; t++) {
                            const pal = groupPalette[t] || { name: `Kelompok ${t}`, label: `Kelompok ${t}` };
                            const isCurrent = t === currentTeam;
                            optsHtml += `
                                <button type="button" class="btnExecuteMoveTeam p-2.5 rounded-xl border text-xs font-bold transition-all text-left flex items-center justify-between ${isCurrent ? 'bg-blue-600/20 border-blue-500 text-blue-300 pointer-events-none' : 'bg-slate-800/90 hover:bg-slate-700 border-slate-700 text-slate-200'}" data-team="${t}">
                                    <span>${pal.label} (${pal.colorName})</span>
                                    ${isCurrent ? '<i data-lucide="check" class="w-3.5 h-3.5 text-blue-400"></i>' : ''}
                                </button>
                            `;
                        }
                        if (moveGroupOptionsGrid) moveGroupOptionsGrid.innerHTML = optsHtml;

                        modalMoveParticipant?.classList.remove('hidden');
                        if (typeof lucide !== 'undefined') lucide.createIcons();

                        document.querySelectorAll('.btnExecuteMoveTeam').forEach(b => {
                            b.addEventListener('click', async () => {
                                const newTeam = parseInt(b.getAttribute('data-team'));
                                if (!moveTargetParticipantId || !newTeam) return;

                                try {
                                    const res = await fetch(moveParticipantUrl, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': csrfToken
                                        },
                                        body: JSON.stringify({
                                            participant_id: moveTargetParticipantId,
                                            team: newTeam
                                        })
                                    });

                                    const json = await res.json();
                                    if (res.ok && json.success) {
                                        modalMoveParticipant?.classList.add('hidden');
                                        showToast(json.message, 'success');
                                        await pollParticipants();
                                    } else {
                                        throw new Error(json.message || 'Gagal memindahkan peserta.');
                                    }
                                } catch (err) {
                                    showToast(err.message, 'error');
                                } finally {
                                    moveTargetParticipantId = null;
                                }
                            });
                        });
                    };
                });
            }

            btnCloseMoveModal?.addEventListener('click', () => {
                modalMoveParticipant?.classList.add('hidden');
                moveTargetParticipantId = null;
            });

            // 6. TOGGLE KUNCI RUANGAN
            const btnToggleLock = document.getElementById('btnToggleLock');
            const lockIconWrapper = document.getElementById('lockIconWrapper');
            const lockText = document.getElementById('lockText');

            btnToggleLock?.addEventListener('click', async () => {
                try {
                    const res = await fetch(toggleLockUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        const locked = data.is_locked;
                        lockText.textContent = locked ? 'Ruangan Dikunci' : 'Ruangan Terbuka';
                        if (lockIconWrapper) {
                            lockIconWrapper.innerHTML = `<i data-lucide="${locked ? 'lock' : 'unlock'}" id="lockIcon" class="w-4 h-4 ${locked ? 'text-rose-400' : 'text-emerald-400'}" aria-hidden="true"></i>`;
                        }
                        showToast(data.message, locked ? 'error' : 'success');
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                    }
                } catch (err) {
                    showToast('Gagal mengubah status ruangan.', 'error');
                }
            });

            // 7. FULLSCREEN TOGGLE (F11)
            const btnFullscreen = document.getElementById('btnFullscreen');
            btnFullscreen?.addEventListener('click', () => {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                } else {
                    document.exitFullscreen().catch(() => {});
                }
            });

            // 8. SYNTHESIZER AUDIO AMBIENCE (Web Audio API Tanpa File Eksternal)
            const btnToggleMusic = document.getElementById('btnToggleMusic');
            const musicIconWrapper = document.getElementById('musicIconWrapper');
            const musicText = document.getElementById('musicText');
            let audioCtx = null;
            let musicTimer = null;
            let isMusicPlaying = false;

            function playChimeNote(freq, time) {
                if (!audioCtx) return;
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, time);
                gain.gain.setValueAtTime(0.04, time);
                gain.gain.exponentialRampToValueAtTime(0.0001, time + 0.8);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(time);
                osc.stop(time + 0.8);
            }

            function startChimeRhythm() {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                if (audioCtx.state === 'suspended') audioCtx.resume();

                const pentatonic = [261.63, 293.66, 329.63, 392.00, 440.00, 523.25]; // C D E G A C
                let step = 0;

                musicTimer = setInterval(() => {
                    const now = audioCtx.currentTime;
                    const note = pentatonic[step % pentatonic.length];
                    playChimeNote(note, now);
                    if (step % 4 === 0) playChimeNote(pentatonic[0] / 2, now);
                    step++;
                }, 800);
            }

            function stopChimeRhythm() {
                if (musicTimer) clearInterval(musicTimer);
                musicTimer = null;
            }

            btnToggleMusic?.addEventListener('click', () => {
                isMusicPlaying = !isMusicPlaying;
                if (isMusicPlaying) {
                    startChimeRhythm();
                    musicText.textContent = 'Musik Nyala';
                    if (musicIconWrapper) {
                        musicIconWrapper.innerHTML = `<i data-lucide="volume-2" id="musicIcon" class="w-4 h-4 text-emerald-400" aria-hidden="true"></i>`;
                    }
                    showToast('Musik latar lobi diaktifkan', 'info');
                } else {
                    stopChimeRhythm();
                    musicText.textContent = 'Musik Mati';
                    if (musicIconWrapper) {
                        musicIconWrapper.innerHTML = `<i data-lucide="volume-x" id="musicIcon" class="w-4 h-4 text-slate-500" aria-hidden="true"></i>`;
                    }
                }
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });

            // Keyboard Shortcuts
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeQrModal();
                    modalConfirmKick?.classList.add('hidden');
                }
            });
        });
    </script>
</body>
</html>
