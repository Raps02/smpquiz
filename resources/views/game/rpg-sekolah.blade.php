<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🏫 Petualangan Sekolah 2D (School Quest RPG) - {{ $room->title ?? $room->quiz_title ?? 'SMP' }} | QuizMaster</title>
    @include('partials.prevent-back-cache')
    @include('partials.broadcasting-config')
    @vite(['resources/js/app.js'])

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Pixelify+Sans:wght@600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Confetti Library -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Tailwind CSS (Support CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        :root {
            --primary: #10b981;
            --primary-hover: #059669;
            --surface: rgba(15, 23, 42, 0.88);
            --surface-border: rgba(255, 255, 255, 0.15);
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
            user-select: none;
        }
        html, body {
            width: 100%;
            height: 100%;
            overflow: hidden;
            background-color: #0b1120;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: #f8fafc;
        }
        .pixel-font {
            font-family: 'Pixelify Sans', 'Fredoka', cursive;
        }
        canvas#rpgCanvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            display: block;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
            background: #111827;
            z-index: 1;
        }
        .glass-panel {
            background: rgba(15, 23, 42, 0.82);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
        }
        /* Mobile Touch Controls */
        #touchControls {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 20;
        }
        #touchControls > * {
            pointer-events: auto;
        }
        .touch-action-btn {
            position: absolute;
            bottom: 24px;
            right: 24px;
            width: 68px;
            height: 68px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #10b981, #059669);
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.45), 0 0 0 3px rgba(255, 255, 255, 0.25);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 800;
            cursor: pointer;
            transition: transform 0.1s, box-shadow 0.1s;
        }
        .touch-action-btn:active {
            transform: scale(0.92);
        }
        .joystick-zone {
            position: absolute;
            bottom: 24px;
            left: 24px;
            width: 110px;
            height: 110px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.08);
            border: 2px dashed rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .joystick-knob {
            width: 48px;
            height: 48px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #38bdf8, #0284c7);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.5);
            position: absolute;
            pointer-events: none;
            transition: transform 0.05s ease-out;
        }
        @keyframes bounceSlow {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }
        .animate-bounce-slow {
            animation: bounceSlow 1.8s ease-in-out infinite;
        }
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6); }
            50% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
        }
        .pulse-action {
            animation: pulseGlow 2s infinite;
        }
    </style>
</head>
<body class="select-none bg-slate-950 text-slate-100" style="background-color: #0b1220; color: #f8fafc;">

    <!-- 1. Canvas Layar Game 2D RPG -->
    <canvas id="rpgCanvas"></canvas>

    <!-- 2. Modern Floating HUD -->
    <div id="gameHud" class="fixed inset-0 pointer-events-none z-10 p-3 sm:p-4 {{ !empty($isHost) ? 'pt-14 md:pt-4' : '' }} flex flex-col justify-between">
        
        <!-- Top Bar: Profil Siswa, Lokasi Ruangan, Utility & Status Kuis (Tertata Rapi Tanpa Tumpang Tindih) -->
        <div class="flex items-start justify-between gap-3 w-full">
            
            <!-- Kiri Atas: Profil Pemain + Tombol Aksi Cepat (Avatar, Audio, Progress) -->
            <div class="pointer-events-auto flex items-center flex-wrap gap-2">
                
                <!-- Kartu Identitas Siswa -->
                <div class="flex items-center gap-2.5 glass-panel px-3 py-1.5 rounded-2xl border border-white/10 shadow-lg">
                    <!-- Avatar Thumbnail (Bisa Diklik Untuk Ganti Karakter) -->
                    <button type="button" id="btnOpenAvatarModal" class="relative group" title="Klik untuk ganti karakter">
                        <div id="playerAvatarDisplay" class="w-10 h-10 rounded-xl bg-slate-800/80 border border-emerald-400/30 flex items-center justify-center overflow-hidden group-hover:border-emerald-400 transition-colors p-1">
                            <img id="hudAvatarImg" src="{{ asset('assets/school_rpg/avatar_boy.png') }}" class="w-auto h-full max-h-8 object-contain" alt="Avatar">
                        </div>
                        <span class="absolute -bottom-1 -right-1 w-4 h-4 rounded-full bg-emerald-500 text-slate-950 flex items-center justify-center text-[9px] font-black shadow">✎</span>
                    </button>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span id="hudPlayerName" class="font-extrabold text-xs sm:text-sm text-white max-w-[110px] sm:max-w-[150px] truncate">{{ $playerName ?? 'Siswa' }}</span>
                            @if(!empty($room->sub_rooms_enabled) && !empty($room->arena_id))
                                <span class="px-1.5 py-0.5 rounded-md bg-cyan-500/20 text-cyan-300 border border-cyan-400/40 text-[9px] font-black">Arena {{ $room->arena_id }}</span>
                            @endif
                            <span id="hudRankBadge" class="px-1.5 py-0.2 rounded-md bg-amber-400 text-slate-950 text-[10px] font-black">#1</span>
                        </div>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-xs font-black text-emerald-400 flex items-center gap-1">
                                <i data-lucide="award" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                <span id="hudScoreText">{{ $initialScore ?? 0 }} XP</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Indikator Pos Kuis Selesai -->
                <button type="button" id="btnQuestOverview" class="glass-panel hover:bg-slate-800/80 text-white px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 border border-white/10 active:scale-95 transition-all shadow-md" title="Daftar Pos Kuis Sekolah">
                    <i data-lucide="clipboard-check" class="w-4 h-4 text-emerald-400" aria-hidden="true"></i>
                    <span id="hudQuestProgress">0 / 6 Pos</span>
                </button>

                <!-- Tombol Audio Mute/Unmute -->
                <button type="button" id="btnToggleSound" class="glass-panel hover:bg-slate-800/80 text-white w-9 h-9 rounded-xl flex items-center justify-center border border-white/10 active:scale-95 transition-all shadow-md" title="Suara Permainan">
                    <i data-lucide="volume-2" id="soundIcon" class="w-4 h-4 text-yellow-300" aria-hidden="true"></i>
                </button>

            </div>

            <!-- Tengah Atas: Lokasi Ruangan Dinamis (Zone Badge) -->
            <div id="locationBadge" class="hidden md:flex pointer-events-auto items-center gap-2 glass-panel px-4 py-2 rounded-full border border-emerald-500/30 text-emerald-300 font-extrabold text-xs shadow-md">
                <i data-lucide="map-pin" class="w-4 h-4 text-emerald-400 animate-bounce-slow" aria-hidden="true"></i>
                <span id="currentRoomName">Halaman & Lapangan Sekolah</span>
            </div>

            <!-- Kanan Atas: Jika Host, host-game-controls yang tampil secara rapi. Jika Siswa, tombol Papan Peringkat -->
            <div class="pointer-events-auto flex items-center gap-1.5">
                @if(empty($isHost))
                <button type="button" id="btnOpenLeaderboard" class="glass-panel hover:bg-slate-800/80 text-white px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 border border-white/10 active:scale-95 transition-all shadow-md" title="Peringkat Kelas">
                    <i data-lucide="trophy" class="w-4 h-4 text-amber-400" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Peringkat</span>
                </button>
                <a href="{{ route('landing') }}" class="glass-panel hover:bg-rose-500/20 text-rose-300 hover:text-white px-3 py-2 rounded-xl text-xs font-bold flex items-center gap-1 border border-rose-500/30 active:scale-95 transition-all shadow-md">
                    <i data-lucide="log-out" class="w-3.5 h-3.5" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Keluar</span>
                </a>
                @endif
                <!-- Jika Host, area ini sengaja dibiarkan kosong agar host-hud-bar dari host-game-controls tidak bertumpuk -->
            </div>

        </div>

        <!-- Middle Prompt Notification / Interaction Hint -->
        <div id="hudInteractionToast" class="pointer-events-none self-center opacity-0 translate-y-3 transition-all duration-300 glass-panel px-5 py-2.5 rounded-full border border-yellow-400/40 text-yellow-300 font-extrabold text-xs sm:text-sm flex items-center gap-2 shadow-2xl">
            <span class="w-2 h-2 rounded-full bg-yellow-400 animate-ping"></span>
            <span id="interactionToastText">Tekan [E] atau Ketuk Tombol untuk Berinteraksi!</span>
        </div>

        <!-- Bottom Bar: Desktop Hint -->
        <div class="flex items-end justify-between w-full">
            
            <!-- Petunjuk Kontrol Desktop -->
            <div class="hidden sm:flex pointer-events-auto items-center gap-2 glass-panel px-3.5 py-1.5 rounded-xl border border-white/10 text-[11px] text-slate-300">
                <span class="flex items-center gap-1 font-mono font-bold bg-white/10 px-1.5 py-0.5 rounded text-white">WASD / Panah</span>
                <span>Jalan</span>
                <span class="text-slate-500">&bull;</span>
                <span class="flex items-center gap-1 font-mono font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-1.5 py-0.5 rounded">E / Spasi</span>
                <span>Bicara / Kuis</span>
            </div>

        </div>

    </div>

    <!-- 3. Mobile Touch Joystick & Action Button -->
    <div id="touchControls" class="sm:hidden">
        <!-- Virtual Analog Joystick Zone -->
        <div id="joystickZone" class="joystick-zone">
            <div id="joystickKnob" class="joystick-knob"></div>
        </div>

        <!-- Touch Action Button -->
        <button type="button" id="touchActionBtn" class="touch-action-btn pulse-action" aria-label="Bicara atau Kerjakan Soal">
            <i data-lucide="sparkles" class="w-6 h-6 stroke-[2.5]" aria-hidden="true"></i>
            <span class="text-[10px] tracking-tight mt-0.5">AKSI</span>
        </button>
    </div>

    <!-- 4. MODAL: Kerjakan Kuis Interaktif (Question Modal) -->
    <div id="questionModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-50 hidden items-center justify-center p-4 transition-opacity duration-200">
        <div class="w-full max-w-lg glass-panel bg-slate-900/95 border border-emerald-500/30 rounded-3xl p-6 sm:p-7 shadow-2xl relative flex flex-col max-h-[90vh] overflow-hidden transform transition-transform duration-200 scale-95" id="questionModalBox">
            
            <!-- Modal Header -->
            <div class="flex items-center justify-between border-b border-white/10 pb-4 mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-emerald-400">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <span id="modalStationTitle" class="text-[11px] font-bold text-emerald-400 uppercase tracking-wider block">Pos 1: Halaman Sekolah</span>
                        <h4 id="modalQuestionNumber" class="text-base font-extrabold text-white">Soal Tantangan SMP</h4>
                    </div>
                </div>
                <button type="button" id="btnCloseQuestionModal" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 flex items-center justify-center transition-colors">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Question Body -->
            <div class="overflow-y-auto flex-1 pr-1 space-y-4">
                
                <!-- Teks Soal -->
                <div class="bg-white/5 border border-white/10 p-4 rounded-2xl">
                    <p id="modalQuestionText" class="text-sm sm:text-base font-bold text-slate-100 leading-relaxed">
                        Memuat pertanyaan kuis...
                    </p>
                </div>

                <!-- Petunjuk / Hint -->
                <div id="modalHintBox" class="hidden bg-amber-500/10 border border-amber-500/20 p-3 rounded-xl text-xs text-amber-200 flex items-start gap-2">
                    <i data-lucide="lightbulb" class="w-4 h-4 text-amber-400 shrink-0 mt-0.5"></i>
                    <span id="modalHintText">Petunjuk soal akan tampil di sini.</span>
                </div>

                <!-- Opsi Jawaban Pilihan Ganda -->
                <div id="modalOptionsList" class="space-y-2.5 pt-1">
                    <!-- Dinamis via JS -->
                </div>

                <!-- Explanation / Pembahasan -->
                <div id="modalExplanationBox" class="hidden p-4 rounded-2xl border text-xs sm:text-sm space-y-1.5 transition-all">
                    <div class="flex items-center gap-1.5 font-bold" id="modalExplanationTitle">
                        <i data-lucide="check-circle" class="w-4 h-4"></i>
                        <span>Pembahasan Soal</span>
                    </div>
                    <p id="modalExplanationText" class="text-slate-300 leading-relaxed"></p>
                </div>

            </div>

            <!-- Modal Footer -->
            <div class="border-t border-white/10 pt-4 mt-4 flex items-center justify-between">
                <button type="button" id="btnToggleHint" class="text-xs font-bold text-slate-400 hover:text-amber-300 flex items-center gap-1.5 transition-colors">
                    <i data-lucide="help-circle" class="w-4 h-4"></i>
                    <span>Lihat Petunjuk</span>
                </button>
                <button type="button" id="btnNextQuestion" class="hidden px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-black text-xs sm:text-sm active:scale-95 transition-transform flex items-center gap-1.5 shadow-lg shadow-emerald-500/25" style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%); color: #ffffff !important;">
                    <span>Lanjutkan Eksplorasi</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </div>

        </div>
    </div>

    <!-- 5. MODAL: Pemilihan Karakter Avatar (Karakter Baru Tiga Pilihan: Laki, Cewe, Guru) -->
    <div id="avatarModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-50 hidden items-center justify-center p-4">
        <div class="w-full max-w-md glass-panel bg-slate-900/95 border border-white/15 rounded-3xl p-6 shadow-2xl relative">
            <div class="flex items-center justify-between border-b border-white/10 pb-3 mb-4">
                <div class="flex items-center gap-2 text-emerald-400">
                    <i data-lucide="user-check" class="w-5 h-5"></i>
                    <h4 class="font-extrabold text-base text-white">Pilih Karakter Sekolah</h4>
                </div>
                <button type="button" id="btnCloseAvatarModal" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 flex items-center justify-center">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <p class="text-xs text-slate-400 mb-4">Pilih karakter yang mewakili dirimu saat menjelajah sekolah:</p>

            <div class="grid grid-cols-3 gap-3" id="avatarOptionList">
                
                <!-- Avatar 1: Siswa Laki-laki -->
                <button type="button" data-avatar-type="boy" class="avatar-card p-3 rounded-2xl border-2 border-emerald-500 bg-emerald-500/15 flex flex-col items-center gap-2 transition-all hover:scale-105 active:scale-95 text-center">
                    <div class="w-16 h-20 rounded-xl bg-slate-800/80 border border-white/10 flex items-center justify-center overflow-hidden p-1.5">
                        <img src="{{ asset('assets/school_rpg/avatar_boy.png') }}" class="w-auto h-full max-h-16 object-contain" alt="Siswa Laki-laki">
                    </div>
                    <span class="font-extrabold text-xs text-white">Siswa Laki</span>
                    <span class="text-[10px] text-emerald-300">Seragam SMP</span>
                </button>

                <!-- Avatar 2: Siswa Perempuan -->
                <button type="button" data-avatar-type="girl" class="avatar-card p-3 rounded-2xl border-2 border-white/10 bg-slate-800/40 flex flex-col items-center gap-2 transition-all hover:scale-105 active:scale-95 text-center">
                    <div class="w-16 h-20 rounded-xl bg-slate-800/80 border border-white/10 flex items-center justify-center overflow-hidden p-1.5">
                        <img src="{{ asset('assets/school_rpg/avatar_girl.png') }}" class="w-auto h-full max-h-16 object-contain" alt="Siswa Perempuan">
                    </div>
                    <span class="font-extrabold text-xs text-white">Siswa Cewe</span>
                    <span class="text-[10px] text-slate-400">Seragam SMP</span>
                </button>

                <!-- Avatar 3: Guru Pengajar -->
                <button type="button" data-avatar-type="teacher" class="avatar-card p-3 rounded-2xl border-2 border-white/10 bg-slate-800/40 flex flex-col items-center gap-2 transition-all hover:scale-105 active:scale-95 text-center">
                    <div class="w-16 h-20 rounded-xl bg-slate-800/80 border border-white/10 flex items-center justify-center overflow-hidden p-1.5">
                        <img src="{{ asset('assets/school_rpg/avatar_teacher.png') }}" class="w-auto h-full max-h-16 object-contain" alt="Guru Pengajar">
                    </div>
                    <span class="font-extrabold text-xs text-white">Guru</span>
                    <span class="text-[10px] text-slate-400">Formal</span>
                </button>

            </div>

            <button type="button" id="btnSaveAvatar" class="w-full mt-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-black text-xs active:scale-95 transition-transform shadow-lg shadow-emerald-500/20" style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%); color: #ffffff !important;">
                Gunakan Karakter Ini
            </button>
        </div>
    </div>

    <!-- 6. MODAL: Leaderboard Peringkat Kelas Real-time -->
    <div id="leaderboardModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-50 hidden items-center justify-center p-4">
        <div class="w-full max-w-md glass-panel bg-slate-900/95 border border-amber-500/30 rounded-3xl p-6 shadow-2xl relative">
            <div class="flex items-center justify-between border-b border-white/10 pb-3 mb-4">
                <div class="flex items-center gap-2 text-amber-400">
                    <i data-lucide="trophy" class="w-5 h-5"></i>
                    <h4 class="font-extrabold text-base text-white">Peringkat Eksplorasi Kelas</h4>
                </div>
                <button type="button" id="btnCloseLeaderboard" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 flex items-center justify-center">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <div class="space-y-2 max-h-[60vh] overflow-y-auto pr-1" id="leaderboardListContainer">
                <div class="text-center py-8 text-xs text-slate-400">Memuat peringkat teman sekelas...</div>
            </div>
        </div>
    </div>

    <!-- 7. MODAL: Evaluasi / Kemenangan Akhir -->
    <div id="victoryModal" class="fixed inset-0 bg-slate-950/85 backdrop-blur-md z-50 hidden items-center justify-center p-4">
        <div class="w-full max-w-md glass-panel bg-slate-900/95 border border-amber-500/40 rounded-3xl p-6 sm:p-8 text-center shadow-2xl relative">
            <div class="w-20 h-20 rounded-3xl bg-amber-400/20 border border-amber-400/40 flex items-center justify-center mx-auto mb-4 text-amber-400 text-3xl shadow-lg">
                🎓
            </div>
            <h3 class="text-xl font-black text-white">Petualangan Sekolah Selesai!</h3>
            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                Hebat! Kamu telah berhasil menjelajahi seluruh ruangan sekolah dan menyelesaikan semua pos kuis tantangan.
            </p>

            <div class="grid grid-cols-2 gap-3 my-4">
                <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">Total Skor</span>
                    <span id="finalScoreDisplay" class="text-2xl font-black text-emerald-400 block mt-0.5">600 XP</span>
                </div>
                <div class="p-3 rounded-2xl bg-white/5 border border-white/10">
                    <span class="text-[10px] font-bold text-slate-400 uppercase">Pos Kuis</span>
                    <span id="finalPosDisplay" class="text-2xl font-black text-cyan-400 block mt-0.5">6 / 6</span>
                </div>
            </div>

            <!-- Tinjau Pembahasan & Kunci Jawaban Lengkap (Di Akhir Game) -->
            <div class="w-full text-left space-y-2 mb-4">
                <div class="flex items-center justify-between border-b border-white/10 pb-1.5">
                    <span class="text-xs font-black text-amber-300 uppercase tracking-wider flex items-center gap-1.5">
                        <span>📖</span>
                        <span>Pembahasan & Kunci Jawaban</span>
                    </span>
                    <span class="text-[10px] font-bold text-slate-400" id="rpgReviewCount">6 Pos</span>
                </div>
                <div id="rpgReviewList" class="space-y-2 max-h-48 overflow-y-auto pr-1 text-xs">
                    <!-- Rendered via JS -->
                </div>
            </div>

            <button type="button" onclick="location.reload()" class="w-full py-3 rounded-xl bg-brand-emerald hover:bg-emerald-600 text-white font-extrabold text-sm active:scale-95 transition-transform shadow-lg shadow-emerald-500/25">
                Main Lagi / Eksplorasi Bebas
            </button>
        </div>
    </div>

    <!-- Data Room & Pertanyaan dari Guru -->
    <script>
        const ROOM_DATA = {
            code: "{{ $room->code ?? $room->room_code ?? '682910' }}",
            title: "{{ $room->title ?? $room->quiz_title ?? 'Petualangan Sekolah 2D' }}",
            subject: "{{ $room->subject ?? 'Materi SMP' }}",
            timeLimit: {{ (int) ($room->time_limit ?? 30) }}
        };

        const QUESTIONS = @json($questions ?? []);
        const CURRENT_PLAYER_NAME = "{{ $playerName ?? 'Siswa' }}";
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const IS_HOST = {{ !empty($isHost) ? 'true' : 'false' }};
        const ASSET_PATHS = {
            map: "{{ asset('assets/school_rpg/school_map.png') }}",
            boy: "{{ asset('assets/school_rpg/char_boy.png') }}",
            girl: "{{ asset('assets/school_rpg/char_girl.png') }}",
            teacher: "{{ asset('assets/school_rpg/char_teacher.png') }}",
            easel: "{{ asset('assets/school_rpg/quiz_easel.png') }}",
            avatar_boy: "{{ asset('assets/school_rpg/avatar_boy.png') }}",
            avatar_girl: "{{ asset('assets/school_rpg/avatar_girl.png') }}",
            avatar_teacher: "{{ asset('assets/school_rpg/avatar_teacher.png') }}"
        };
    </script>

    <!-- 8. Pure Web Audio Synthesizer -->
    <script>
        class SoundFX {
            constructor() {
                this.enabled = true;
                this.ctx = null;
            }
            init() {
                if (!this.ctx) {
                    const AudioContext = window.AudioContext || window.webkitAudioContext;
                    this.ctx = new AudioContext();
                }
                if (this.ctx && this.ctx.state === 'suspended') {
                    this.ctx.resume();
                }
            }
            toggle() {
                this.enabled = !this.enabled;
                return this.enabled;
            }
            step() {
                if (!this.enabled) return;
                try {
                    this.init();
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    osc.type = 'triangle';
                    osc.frequency.setValueAtTime(110, this.ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(35, this.ctx.currentTime + 0.04);
                    gain.gain.setValueAtTime(0.04, this.ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + 0.04);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start();
                    osc.stop(this.ctx.currentTime + 0.04);
                } catch (e) {}
            }
            chime() {
                if (!this.enabled) return;
                try {
                    this.init();
                    const notes = [523.25, 659.25, 783.99]; // C5, E5, G5
                    notes.forEach((freq, i) => {
                        const osc = this.ctx.createOscillator();
                        const gain = this.ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, this.ctx.currentTime + i * 0.06);
                        gain.gain.setValueAtTime(0.12, this.ctx.currentTime + i * 0.06);
                        gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + i * 0.06 + 0.2);
                        osc.connect(gain);
                        gain.connect(this.ctx.destination);
                        osc.start(this.ctx.currentTime + i * 0.06);
                        osc.stop(this.ctx.currentTime + i * 0.06 + 0.2);
                    });
                } catch (e) {}
            }
            correct() {
                if (!this.enabled) return;
                try {
                    this.init();
                    const notes = [523.25, 659.25, 783.99, 1046.50]; // C5, E5, G5, C6
                    notes.forEach((freq, i) => {
                        const osc = this.ctx.createOscillator();
                        const gain = this.ctx.createGain();
                        osc.type = 'triangle';
                        osc.frequency.setValueAtTime(freq, this.ctx.currentTime + i * 0.08);
                        gain.gain.setValueAtTime(0.18, this.ctx.currentTime + i * 0.08);
                        gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + i * 0.08 + 0.35);
                        osc.connect(gain);
                        gain.connect(this.ctx.destination);
                        osc.start(this.ctx.currentTime + i * 0.08);
                        osc.stop(this.ctx.currentTime + i * 0.08 + 0.35);
                    });
                } catch (e) {}
            }
            wrong() {
                if (!this.enabled) return;
                try {
                    this.init();
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    osc.type = 'sawtooth';
                    osc.frequency.setValueAtTime(220, this.ctx.currentTime);
                    osc.frequency.exponentialRampToValueAtTime(110, this.ctx.currentTime + 0.25);
                    gain.gain.setValueAtTime(0.15, this.ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + 0.25);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start();
                    osc.stop(this.ctx.currentTime + 0.25);
                } catch (e) {}
            }
        }
        window.sfx = new SoundFX();
    </script>

    <!-- 8.5 Konfigurasi Wall Terpisah (Mudah Diedit / Ditempel) -->
    @include('game.partials.rpg-sekolah-walls')

    <!-- 9. Game Engine Core (Canvas 2D RPG) -->
    <script>
        class SchoolRpgEngine {
            constructor() {
                this.canvas = document.getElementById('rpgCanvas');
                this.ctx = this.canvas.getContext('2d');

                // Map constants (sesuai referensi_baru.jpeg)
                this.mapWidth = 1024;
                this.mapHeight = 512;

                // Loaded images
                this.images = {};
                this.assetsLoaded = false;

                // Player state (sprite proporsional 16x32 px sesuai skala map)
                this.player = {
                    x: 232, // Mulai di halaman depan jalur trotoar
                    y: 240,
                    width: 16,
                    height: 32,
                    speed: 120, // px per sec
                    direction: 0, // 0: Down, 1: Up, 2: Right, 3: Left (sesuai 4 baris spritesheet)
                    frame: 0,
                    animTimer: 0,
                    isMoving: false,
                    avatarType: 'boy',
                    name: CURRENT_PLAYER_NAME,
                    score: {{ $initialScore ?? 0 }}
                };

                // Camera state (ditinggikan / zoomed out agar seluruh peta tampak megah)
                this.camera = {
                    x: 0,
                    y: 0,
                    scale: 1.0
                };

                // Input state
                this.keys = {};
                this.joystickVector = { x: 0, y: 0 };

                // Collision boxes (AABBs) dimuat dari file terpisah: resources/views/game/partials/rpg-sekolah-walls.blade.php
                this.collisions = (window.SCHOOL_RPG_WALLS && Array.isArray(window.SCHOOL_RPG_WALLS))
                    ? [...window.SCHOOL_RPG_WALLS]
                    : [];

                // Pos Kuis Ruangan diinisialisasi dinamis sesuai jumlah soal di Bank Soal (10 soal = 10 pos)
                this.setupQuestions();
                this.answersHistory = [];

                this.activeNearbyStation = null;
                this.lastTime = performance.now();
                this.stepSoundTimer = 0;

                this.initCanvasSize();
                this.bindEvents();
                this.loadAssets();
            }

            setupQuestions() {
                this.questionsList = Array.isArray(QUESTIONS) && QUESTIONS.length > 0 ? QUESTIONS : [
                    {
                        pertanyaan: 'Sila ke-3 Pancasila dilambangkan dengan pohon beringin yang berbunyi...',
                        pilihan: [
                            { teks: 'Ketuhanan Yang Maha Esa', benar: false },
                            { teks: 'Persatuan Indonesia', benar: true },
                            { teks: 'Kemanusiaan yang adil dan beradab', benar: false },
                            { teks: 'Keadilan sosial bagi seluruh rakyat Indonesia', benar: false }
                        ],
                        petunjuk: 'Menekankan persatuan seluruh rakyat Indonesia.',
                        pembahasan: 'Pohon beringin melambangkan tempat berteduh dan persatuan seluruh bangsa Indonesia.'
                    },
                    {
                        pertanyaan: 'Zat makanan yang berfungsi sebagai sumber energi utama bagi tubuh siswa adalah...',
                        pilihan: [
                            { teks: 'Protein', benar: false },
                            { teks: 'Karbohidrat', benar: true },
                            { teks: 'Vitamin C', benar: false },
                            { teks: 'Kalsium', benar: false }
                        ],
                        petunjuk: 'Ditemukan melimpah pada nasi, jagung, dan gandum.',
                        pembahasan: 'Karbohidrat dipecah menjadi glukosa yang menjadi bahan bakar utama energi sel tubuh.'
                    },
                    {
                        pertanyaan: 'Hasil dari operasi matematika (-15) + 8 x 4 adalah...',
                        pilihan: [
                            { teks: '17', benar: true },
                            { teks: '-17', benar: false },
                            { teks: '47', benar: false },
                            { teks: '-47', benar: false }
                        ],
                        petunjuk: 'Dahulukan perkalian sebelum penjumlahan.',
                        pembahasan: '8 x 4 = 32. Kemudian (-15) + 32 = 17.'
                    },
                    {
                        pertanyaan: 'Organel sel yang berfungsi sebagai tempat fotosintesis pada tumbuhan adalah...',
                        pilihan: [
                            { teks: 'Mitokondria', benar: false },
                            { teks: 'Kloroplas', benar: true },
                            { teks: 'Ribosom', benar: false },
                            { teks: 'Vakuola', benar: false }
                        ],
                        petunjuk: 'Mengandung pigmen hijau daun bernama klorofil.',
                        pembahasan: 'Kloroplas mengandung klorofil untuk menangkap energi cahaya matahari.'
                    },
                    {
                        pertanyaan: 'Teks yang berisi petunjuk langkah-langkah membuat atau melakukan sesuatu disebut...',
                        pilihan: [
                            { teks: 'Teks Narasi', benar: false },
                            { teks: 'Teks Prosedur', benar: true },
                            { teks: 'Teks Eksplanasi', benar: false },
                            { teks: 'Teks Deskripsi', benar: false }
                        ],
                        petunjuk: 'Sering dijumpai pada resep masakan atau panduan instalasi.',
                        pembahasan: 'Teks prosedur memuat tujuan, bahan/alat, dan urutan tahapan yang logis.'
                    },
                    {
                        pertanyaan: 'Alat ukur massa standar yang biasa digunakan di laboratorium IPA adalah...',
                        pilihan: [
                            { teks: 'Termometer', benar: false },
                            { teks: 'Neraca Ohaus', benar: true },
                            { teks: 'Gelas Ukur', benar: false },
                            { teks: 'Mikrometer Sekrup', benar: false }
                        ],
                        petunjuk: 'Memiliki 3 atau 4 lengan berskala.',
                        pembahasan: 'Neraca Ohaus digunakan untuk menimbang massa zat kimia atau objek praktikum secara teliti.'
                    }
                ];

                // Titik-titik lokasi pos kuis di peta sekolah (1024 x 512 px)
                const baseLocations = [
                    { name: 'Halaman Depan Sekolah', x: 295, y: 240 },
                    { name: 'Ruang BK (Konseling)', x: 610, y: 125 },
                    { name: 'Unit Kesehatan Siswa (UKS)', x: 835, y: 175 },
                    { name: 'Koridor Utama & Mading', x: 550, y: 290 },
                    { name: 'Ruang Kepala Sekolah & Guru', x: 535, y: 415 },
                    { name: 'Laboratorium Praktikum', x: 830, y: 405 },
                    { name: 'Perpustakaan Literasi', x: 910, y: 125 },
                    { name: 'Kantin Sekolah & Gazebo', x: 200, y: 390 },
                    { name: 'Lapangan Upacara & Olahraga', x: 300, y: 150 },
                    { name: 'Ruang Kelas VII Belajar', x: 610, y: 415 },
                    { name: 'Taman Literasi Barat', x: 340, y: 390 },
                    { name: 'Lobby Sains & Eksperimen', x: 835, y: 290 },
                    { name: 'Pojok Diskusi Siswa', x: 700, y: 290 },
                    { name: 'Ruang Kesenian & Budaya', x: 920, y: 405 },
                    { name: 'Taman Toga & Apotek Hidup', x: 200, y: 150 }
                ];

                const totalQuestions = this.questionsList.length;
                this.stations = [];

                for (let i = 0; i < totalQuestions; i++) {
                    const loc = baseLocations[i % baseLocations.length];
                    const offsetMultiplier = Math.floor(i / baseLocations.length);
                    const offsetX = offsetMultiplier > 0 ? (offsetMultiplier * 20 * (i % 2 === 0 ? 1 : -1)) : 0;
                    const offsetY = offsetMultiplier > 0 ? (offsetMultiplier * 15 * (i % 3 === 0 ? 1 : -1)) : 0;

                    this.stations.push({
                        id: i,
                        name: totalQuestions <= baseLocations.length ? loc.name : `${loc.name} #${i + 1}`,
                        x: Math.min(960, Math.max(100, loc.x + offsetX)),
                        y: Math.min(460, Math.max(110, loc.y + offsetY)),
                        solved: false,
                        isCorrect: false,
                        questionIdx: i,
                        question: this.questionsList[i]
                    });
                }

                this.updateQuestCounter();
            }

            initCanvasSize() {
                this.canvas.width = window.innerWidth;
                this.canvas.height = window.innerHeight;

                // Kamera ditinggikan (zoomed-out bird-eye view)
                // Menyesuaikan skala agar seluruh denah sekolah (1024x512) terlihat utuh seperti di referensi
                const scaleW = this.canvas.width / this.mapWidth;
                const scaleH = this.canvas.height / this.mapHeight;

                if (window.innerWidth < 768) {
                    // Mobile: Zoom sedikit agar karakter dan teks terbaca jelas
                    this.camera.scale = Math.max(0.85, Math.min(scaleW * 1.35, 1.3));
                } else {
                    // Desktop / Laptop: Kamera tinggi penuh menyesuaikan layar
                    this.camera.scale = Math.min(scaleW, scaleH);
                    // Pastikan batas skala proporsional
                    if (this.camera.scale < 0.95) this.camera.scale = 0.95;
                    if (this.camera.scale > 1.35) this.camera.scale = 1.35;
                }
            }

            loadAssets() {
                const toLoad = [
                    { key: 'map', src: ASSET_PATHS.map },
                    { key: 'boy', src: ASSET_PATHS.boy },
                    { key: 'girl', src: ASSET_PATHS.girl },
                    { key: 'teacher', src: ASSET_PATHS.teacher },
                    { key: 'easel', src: ASSET_PATHS.easel }
                ];

                let loadedCount = 0;
                toLoad.forEach(item => {
                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.src = item.src;
                    img.onload = () => {
                        this.images[item.key] = img;
                        loadedCount++;
                        if (loadedCount === toLoad.length) {
                            this.assetsLoaded = true;
                            requestAnimationFrame(this.gameLoop.bind(this));
                        }
                    };
                    img.onerror = () => {
                        console.warn('Gagal memuat aset:', item.key, item.src);
                        loadedCount++;
                        if (loadedCount === toLoad.length) {
                            this.assetsLoaded = true;
                            requestAnimationFrame(this.gameLoop.bind(this));
                        }
                    };
                });
            }

            bindEvents() {
                window.addEventListener('resize', () => {
                    this.initCanvasSize();
                });

                // Keyboard Controls
                window.addEventListener('keydown', (e) => {
                    this.keys[e.key.toLowerCase()] = true;
                    if (e.key === ' ' || e.key.toLowerCase() === 'e' || e.key === 'Enter') {
                        this.triggerInteract();
                    }
                });

                window.addEventListener('keyup', (e) => {
                    this.keys[e.key.toLowerCase()] = false;
                });

                // Touch Joystick
                const zone = document.getElementById('joystickZone');
                const knob = document.getElementById('joystickKnob');
                let touchId = null;
                let zoneRect = null;

                const resetJoystick = () => {
                    this.joystickVector = { x: 0, y: 0 };
                    knob.style.transform = 'translate(0px, 0px)';
                    touchId = null;
                };

                zone?.addEventListener('touchstart', (e) => {
                    if (touchId !== null) return;
                    const touch = e.changedTouches[0];
                    touchId = touch.identifier;
                    zoneRect = zone.getBoundingClientRect();
                    handleTouch(touch);
                }, { passive: false });

                const handleTouch = (touch) => {
                    if (!zoneRect) return;
                    const centerX = zoneRect.left + zoneRect.width / 2;
                    const centerY = zoneRect.top + zoneRect.height / 2;
                    let dx = touch.clientX - centerX;
                    let dy = touch.clientY - centerY;
                    const maxRadius = zoneRect.width / 2 - 8;
                    const dist = Math.hypot(dx, dy);

                    if (dist > maxRadius) {
                        dx = (dx / dist) * maxRadius;
                        dy = (dy / dist) * maxRadius;
                    }

                    knob.style.transform = `translate(${dx}px, ${dy}px)`;
                    this.joystickVector.x = dx / maxRadius;
                    this.joystickVector.y = dy / maxRadius;
                };

                window.addEventListener('touchmove', (e) => {
                    if (touchId === null) return;
                    for (let i = 0; i < e.changedTouches.length; i++) {
                        if (e.changedTouches[i].identifier === touchId) {
                            handleTouch(e.changedTouches[i]);
                            break;
                        }
                    }
                }, { passive: false });

                window.addEventListener('touchend', (e) => {
                    if (touchId === null) return;
                    for (let i = 0; i < e.changedTouches.length; i++) {
                        if (e.changedTouches[i].identifier === touchId) {
                            resetJoystick();
                            break;
                        }
                    }
                });

                window.addEventListener('touchcancel', resetJoystick);

                // Touch Action Button
                document.getElementById('touchActionBtn')?.addEventListener('click', () => {
                    this.triggerInteract();
                });

                // HUD Button Listeners
                document.getElementById('btnToggleSound')?.addEventListener('click', () => {
                    const enabled = window.sfx.toggle();
                    const icon = document.getElementById('soundIcon');
                    if (icon) {
                        icon.setAttribute('data-lucide', enabled ? 'volume-2' : 'volume-x');
                        icon.className = enabled ? 'w-4 h-4 text-yellow-300' : 'w-4 h-4 text-slate-500';
                        if (window.lucide) window.lucide.createIcons();
                    }
                });

                document.getElementById('btnOpenAvatarModal')?.addEventListener('click', () => {
                    document.getElementById('avatarModal')?.classList.remove('hidden');
                    document.getElementById('avatarModal')?.classList.add('flex');
                });

                document.getElementById('btnCloseAvatarModal')?.addEventListener('click', () => {
                    document.getElementById('avatarModal')?.classList.add('hidden');
                    document.getElementById('avatarModal')?.classList.remove('flex');
                });

                // Avatar Card Select
                document.querySelectorAll('.avatar-card').forEach(card => {
                    card.addEventListener('click', () => {
                        const type = card.getAttribute('data-avatar-type');
                        document.querySelectorAll('.avatar-card').forEach(c => {
                            c.classList.remove('border-emerald-500', 'bg-emerald-500/15');
                            c.classList.add('border-white/10', 'bg-slate-800/40');
                        });
                        card.classList.add('border-emerald-500', 'bg-emerald-500/15');
                        card.classList.remove('border-white/10', 'bg-slate-800/40');
                        this.selectedAvatarType = type;
                    });
                });

                document.getElementById('btnSaveAvatar')?.addEventListener('click', () => {
                    if (this.selectedAvatarType) {
                        this.player.avatarType = this.selectedAvatarType;
                        const hudImg = document.getElementById('hudAvatarImg');
                        if (hudImg && ASSET_PATHS['avatar_' + this.selectedAvatarType]) {
                            hudImg.src = ASSET_PATHS['avatar_' + this.selectedAvatarType];
                        }
                    }
                    document.getElementById('avatarModal')?.classList.add('hidden');
                    document.getElementById('avatarModal')?.classList.remove('flex');
                });

                // Leaderboard Modal (Khusus siswa jika dibuka)
                document.getElementById('btnOpenLeaderboard')?.addEventListener('click', () => {
                    this.fetchLeaderboard();
                    document.getElementById('leaderboardModal')?.classList.remove('hidden');
                    document.getElementById('leaderboardModal')?.classList.add('flex');
                });

                document.getElementById('btnCloseLeaderboard')?.addEventListener('click', () => {
                    document.getElementById('leaderboardModal')?.classList.add('hidden');
                    document.getElementById('leaderboardModal')?.classList.remove('flex');
                });

                // Question Modal Close
                document.getElementById('btnCloseQuestionModal')?.addEventListener('click', () => {
                    this.closeQuestionModal();
                });

                document.getElementById('btnNextQuestion')?.addEventListener('click', () => {
                    this.closeQuestionModal();
                });

                document.getElementById('btnToggleHint')?.addEventListener('click', () => {
                    const hintBox = document.getElementById('modalHintBox');
                    hintBox?.classList.toggle('hidden');
                });
            }

            checkCollision(newX, newY) {
                // Hitbox telapak kaki karakter proporsional (12px lebar, 6px tinggi tepat di tumpu bawah)
                const feetX = newX - 6;
                const feetY = newY - 2;
                const feetW = 12;
                const feetH = 6;

                for (let i = 0; i < this.collisions.length; i++) {
                    const c = this.collisions[i];
                    if (
                        feetX < c.x + c.w &&
                        feetX + feetW > c.x &&
                        feetY < c.y + c.h &&
                        feetY + feetH > c.y
                    ) {
                        return true;
                    }
                }
                return false;
            }

            update(delta) {
                if (!document.getElementById('questionModal')?.classList.contains('hidden')) {
                    return;
                }

                let moveX = 0;
                let moveY = 0;

                if (this.keys['w'] || this.keys['arrowup']) moveY -= 1;
                if (this.keys['s'] || this.keys['arrowdown']) moveY += 1;
                if (this.keys['a'] || this.keys['arrowleft']) moveX -= 1;
                if (this.keys['d'] || this.keys['arrowright']) moveX += 1;

                if (Math.abs(this.joystickVector.x) > 0.1) moveX = this.joystickVector.x;
                if (Math.abs(this.joystickVector.y) > 0.1) moveY = this.joystickVector.y;

                const length = Math.hypot(moveX, moveY);
                this.player.isMoving = length > 0.1;

                if (this.player.isMoving) {
                    const normX = moveX / length;
                    const normY = moveY / length;

                    // Update arah jalan sesuai susunan baris spritesheet (0: Down, 1: Up, 2: Right, 3: Left)
                    if (Math.abs(normX) > Math.abs(normY)) {
                        this.player.direction = normX > 0 ? 2 : 3; // 2: Right, 3: Left
                    } else {
                        this.player.direction = normY > 0 ? 0 : 1; // 0: Down, 1: Up
                    }

                    // Sliding collision
                    const stepDist = this.player.speed * delta;
                    const targetX = this.player.x + normX * stepDist;
                    const targetY = this.player.y + normY * stepDist;

                    if (!this.checkCollision(targetX, this.player.y)) {
                        this.player.x = targetX;
                    }
                    if (!this.checkCollision(this.player.x, targetY)) {
                        this.player.y = targetY;
                    }

                    // Frame animation (8 frames per walk cycle, sangat halus)
                    this.player.animTimer += delta;
                    if (this.player.animTimer > 0.085) {
                        this.player.animTimer = 0;
                        this.player.frame = (this.player.frame + 1) % 8;
                    }

                    // Efek suara langkah kaki
                    this.stepSoundTimer += delta;
                    if (this.stepSoundTimer > 0.3) {
                        this.stepSoundTimer = 0;
                        window.sfx.step();
                    }
                } else {
                    this.player.frame = 0;
                }

                // Kamera tinggi (Bird-eye View)
                const viewW = this.canvas.width / this.camera.scale;
                const viewH = this.canvas.height / this.camera.scale;

                // Jika tampilan muat seluruh map, posisikan map persis di tengah layar
                if (viewW >= this.mapWidth) {
                    this.camera.x = -(viewW - this.mapWidth) / 2;
                } else {
                    const targetCamX = this.player.x - viewW / 2;
                    this.camera.x += (targetCamX - this.camera.x) * 0.15;
                    this.camera.x = Math.max(0, Math.min(this.mapWidth - viewW, this.camera.x));
                }

                if (viewH >= this.mapHeight) {
                    this.camera.y = -(viewH - this.mapHeight) / 2;
                } else {
                    const targetCamY = this.player.y - viewH / 2;
                    this.camera.y += (targetCamY - this.camera.y) * 0.15;
                    this.camera.y = Math.max(0, Math.min(this.mapHeight - viewH, this.camera.y));
                }

                this.checkNearbyStations();
                this.updateZoneBadge();
            }

            checkNearbyStations() {
                let closest = null;
                let minDist = 45;

                this.stations.forEach(st => {
                    const dist = Math.hypot(this.player.x - st.x, this.player.y - st.y);
                    if (dist < minDist) {
                        closest = st;
                        minDist = dist;
                    }
                });

                this.activeNearbyStation = closest;
                const toast = document.getElementById('hudInteractionToast');
                const toastText = document.getElementById('interactionToastText');
                const touchBtn = document.getElementById('touchActionBtn');

                if (closest) {
                    if (toast && toastText) {
                        toastText.innerText = closest.solved 
                            ? `Pos ${closest.id + 1} (${closest.name}) Sudah Selesai! ⭐`
                            : `Tekan [E] atau Ketuk Tombol untuk Soal Pos ${closest.id + 1}!`;
                        toast.classList.remove('opacity-0', 'translate-y-3');
                        toast.classList.add('opacity-100', 'translate-y-0');
                    }
                    if (touchBtn) {
                        touchBtn.classList.add('scale-110');
                    }
                } else {
                    if (toast) {
                        toast.classList.add('opacity-0', 'translate-y-3');
                        toast.classList.remove('opacity-100', 'translate-y-0');
                    }
                    if (touchBtn) {
                        touchBtn.classList.remove('scale-110');
                    }
                }
            }

            updateZoneBadge() {
                const px = this.player.x;
                const py = this.player.y;
                let zoneName = 'Halaman & Lapangan Sekolah';

                if (px < 400) {
                    zoneName = 'Halaman & Lapangan Sekolah';
                } else if (px >= 400 && px <= 495 && py >= 250 && py <= 330) {
                    zoneName = 'Teras Masuk Sekolah';
                } else if (px > 495 && px <= 704 && py < 210) {
                    zoneName = 'Ruang Bimbingan Konseling (BK)';
                } else if (px > 704 && py < 225) {
                    zoneName = 'Unit Kesehatan Siswa (UKS)';
                } else if (px > 480 && py >= 210 && py <= 335) {
                    zoneName = 'Koridor Utama & Mading';
                } else if (px >= 480 && px < 650 && py > 335) {
                    zoneName = 'Ruang Kepala Sekolah & Guru';
                } else if (px >= 720 && py > 335) {
                    zoneName = 'Laboratorium Praktikum';
                } else if (px >= 650 && px < 720 && py > 335) {
                    zoneName = 'Lorong Menuju Lab';
                }

                const currentNameEl = document.getElementById('currentRoomName');
                if (currentNameEl) currentNameEl.innerText = zoneName;
            }

            triggerInteract() {
                if (this.activeNearbyStation) {
                    this.openQuestionModal(this.activeNearbyStation);
                }
            }

            openQuestionModal(station) {
                window.sfx.chime();
                const q = station.question;
                if (!q) return;

                document.getElementById('modalStationTitle').innerText = `Pos ${station.id + 1}: ${station.name}`;
                document.getElementById('modalQuestionNumber').innerText = station.solved ? `Tantangan Terjawab (Nilai Tersimpan)` : `Tantangan Soal #${station.id + 1}`;
                document.getElementById('modalQuestionText').innerText = q.pertanyaan;
                document.getElementById('modalHintText').innerText = q.petunjuk || 'Pikirkan dengan cermat berdasarkan materi yang telah dipelajari.';
                document.getElementById('modalHintBox').classList.add('hidden');
                document.getElementById('modalExplanationBox').classList.add('hidden');
                document.getElementById('btnNextQuestion').classList.add('hidden');

                const optionsContainer = document.getElementById('modalOptionsList');
                optionsContainer.innerHTML = '';

                const letters = ['A', 'B', 'C', 'D'];
                q.pilihan.forEach((opt, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `w-full min-h-[48px] p-3 rounded-2xl border text-left text-xs sm:text-sm font-bold flex items-center gap-3 transition-all active:scale-[0.98] ${
                        station.solved 
                            ? (opt.benar ? 'border-emerald-500 bg-emerald-500/20 text-emerald-200' : 'border-white/10 bg-white/5 text-slate-400')
                            : 'border-white/10 bg-white/5 hover:border-emerald-400/50 hover:bg-emerald-500/10 text-slate-200'
                    }`;

                    btn.innerHTML = `
                        <span class="w-7 h-7 rounded-lg ${opt.benar && station.solved ? 'bg-emerald-500 text-slate-950 font-black' : 'bg-white/10 text-white'} flex items-center justify-center shrink-0 font-bold">${letters[idx]}</span>
                        <span class="flex-1">${opt.teks}</span>
                    `;

                    if (!station.solved) {
                        btn.addEventListener('click', () => {
                            this.handleAnswerSubmit(station, opt, btn, idx);
                        });
                    }

                    optionsContainer.appendChild(btn);
                });

                this.questionStartTime = Date.now();
                const modal = document.getElementById('questionModal');
                const box = document.getElementById('questionModalBox');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => {
                    box.classList.remove('scale-95');
                    box.classList.add('scale-100');
                }, 10);
            }

            closeQuestionModal() {
                this.questionStartTime = Date.now();
                const modal = document.getElementById('questionModal');
                const box = document.getElementById('questionModalBox');
                box.classList.remove('scale-100');
                box.classList.add('scale-95');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }, 150);
            }

            handleAnswerSubmit(station, option, selectedBtn, optIdx = 0) {
                const explanationBox = document.getElementById('modalExplanationBox');
                const explanationTitle = document.getElementById('modalExplanationTitle');
                const explanationText = document.getElementById('modalExplanationText');
                const nextBtn = document.getElementById('btnNextQuestion');

                document.querySelectorAll('#modalOptionsList button').forEach(b => {
                    b.disabled = true;
                });

                station.solved = true;
                this.syncScoreToServer(station, optIdx, selectedBtn, explanationBox, explanationTitle, explanationText, nextBtn);
            }

            syncScoreToServer(station, optIdx, selectedBtn, explanationBox, explanationTitle, explanationText, nextBtn) {
                if (!CSRF_TOKEN) return;
                const timeTaken = this.questionStartTime ? Math.max(0.5, Math.round(((Date.now() - this.questionStartTime) / 1000) * 10) / 10) : 5.0;
                fetch(`/game/${ROOM_DATA.code}/submit-task`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        task_id: `station_${station.id}`,
                        option_index: optIdx,
                        student_name: this.player.name,
                        time_taken: timeTaken
                    })
                }).then(res => res.json()).then(data => {
                    const isCorrect = !!(data && data.is_correct);
                    station.isCorrect = isCorrect;

                    // Catat ke answersHistory untuk ditampilkan lengkap di akhir permainan
                    const questionObj = station.question || {};
                    const options = questionObj.pilihan || questionObj.options || [];
                    const correctIdx = (data && typeof data.correct_index === 'number')
                        ? data.correct_index
                        : (typeof questionObj.jawaban === 'number' ? questionObj.jawaban : 0);
                    const chosenText = options[optIdx] ?? `Pilihan ${optIdx + 1}`;
                    const correctText = options[correctIdx] ?? `Pilihan ${correctIdx + 1}`;
                    const explanationStr = (data && data.explanation) || questionObj.pembahasan || 'Pembahasan materi pos kuis.';

                    this.answersHistory.push({
                        stationNum: station.id,
                        stationName: station.name || `Pos ${station.id}`,
                        questionText: questionObj.soal || questionObj.question || `Tantangan Pos ${station.id}`,
                        userAnswer: chosenText,
                        correctAnswer: correctText,
                        isCorrect: isCorrect,
                        explanation: explanationStr
                    });

                    // UI Feedback saat bermain: TIDAK MEMBOCORKAN KUNCI JAWABAN
                    selectedBtn.classList.remove('border-white/10', 'bg-white/5');
                    if (isCorrect) {
                        window.sfx.correct();
                        selectedBtn.classList.add('border-emerald-400', 'bg-emerald-500/25', 'text-white');

                        if (data && data.score !== undefined) {
                            this.player.score = data.score;
                        } else {
                            this.player.score += 100;
                        }
                        document.getElementById('hudScoreText').innerText = `${this.player.score} XP`;

                        try {
                            confetti({
                                particleCount: 50,
                                spread: 60,
                                origin: { y: 0.6 }
                            });
                        } catch (e) {}

                        explanationBox.className = 'p-4 rounded-2xl border text-xs sm:text-sm space-y-1.5 transition-all bg-emerald-500/10 border-emerald-500/30 text-emerald-200';
                        explanationTitle.innerHTML = `<i data-lucide="check-circle" class="w-4 h-4 text-emerald-400"></i><span>Jawaban Tersimpan! (+100 XP)</span>`;
                        explanationText.innerText = 'Jawaban berhasil disimpan. Kunci jawaban dan pembahasan lengkap dapat dilihat di akhir permainan.';
                    } else {
                        window.sfx.wrong();
                        selectedBtn.classList.add('border-sky-400', 'bg-sky-500/20', 'text-sky-200');

                        explanationBox.className = 'p-4 rounded-2xl border text-xs sm:text-sm space-y-1.5 transition-all bg-sky-500/10 border-sky-500/30 text-sky-200';
                        explanationTitle.innerHTML = `<i data-lucide="clock" class="w-4 h-4 text-sky-400"></i><span>Jawaban Tersimpan (+0 XP)</span>`;
                        explanationText.innerText = 'Jawaban berhasil disimpan. Kunci jawaban dan pembahasan lengkap dapat dilihat di akhir permainan.';
                    }

                    explanationBox.classList.remove('hidden');
                    nextBtn.classList.remove('hidden');
                    if (window.lucide) window.lucide.createIcons();

                    this.updateQuestCounter();

                    if (data && data.my_rank) {
                        const rankEl = document.getElementById('hudRankBadge');
                        if (rankEl) {
                            if (data.my_arena && data.my_arena_rank) {
                                rankEl.innerText = `A${data.my_arena}: #${data.my_arena_rank}`;
                            } else {
                                rankEl.innerText = `#${data.my_rank}`;
                            }
                        }
                    }

                    const allSolved = this.stations.every(s => s.solved);
                    if (allSolved) {
                        setTimeout(() => {
                            this.triggerVictory();
                        }, 1200);
                    }
                }).catch(() => {
                    explanationBox.classList.remove('hidden');
                    nextBtn.classList.remove('hidden');
                });
            }

            fetchLeaderboard() {
                const container = document.getElementById('leaderboardListContainer');
                if (!container) return;
                fetch(`/game/${ROOM_DATA.code}/sync-progress`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    const participants = data.participants || [];
                    if (participants.length === 0) {
                        container.innerHTML = `<div class="text-center py-6 text-xs text-slate-400">Belum ada peserta lain yang bergabung.</div>`;
                        return;
                    }

                    container.innerHTML = participants.map((p, idx) => `
                        <div class="flex items-center justify-between p-3 rounded-2xl ${p.name === this.player.name ? 'bg-emerald-500/15 border border-emerald-500/40' : 'bg-white/5 border border-white/10'}">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-lg font-black text-xs flex items-center justify-center ${idx === 0 ? 'bg-amber-400 text-slate-950' : idx === 1 ? 'bg-slate-300 text-slate-950' : idx === 2 ? 'bg-amber-600 text-white' : 'bg-white/10 text-white'}">${idx + 1}</span>
                                <div>
                                    <span class="font-bold text-xs text-white block">${p.name} ${p.name === this.player.name ? '<span class="text-emerald-400 font-extrabold">(Kamu)</span>' : ''}</span>
                                    <span class="text-[10px] text-slate-400">${p.tasks_done || 0} Pos Selesai</span>
                                </div>
                            </div>
                            <span class="font-extrabold text-sm text-emerald-400">${p.score || 0} XP</span>
                        </div>
                    `).join('');
                })
                .catch(() => {
                    container.innerHTML = `<div class="text-center py-6 text-xs text-rose-300">Gagal memuat papan peringkat.</div>`;
                });
            }

            updateQuestCounter() {
                const solvedCount = this.stations.filter(s => s.solved).length;
                const total = this.stations.length;
                const counter = document.getElementById('hudQuestProgress');
                if (counter) counter.innerText = `${solvedCount} / ${total} Pos`;
            }

            triggerVictory() {
                const modal = document.getElementById('victoryModal');
                const finalScore = document.getElementById('finalScoreDisplay');
                const finalPos = document.getElementById('finalPosDisplay');
                if (finalScore) finalScore.innerText = `${this.player.score} XP`;
                if (finalPos) finalPos.innerText = `${this.stations.filter(s => s.solved).length} / ${this.stations.length}`;

                // Render Review / Pembahasan & Kunci Jawaban Lengkap di Akhir Game
                const countEl = document.getElementById('rpgReviewCount');
                if (countEl) countEl.innerText = `${this.answersHistory.length} Pos Selesai`;

                const reviewList = document.getElementById('rpgReviewList');
                if (reviewList) {
                    if (this.answersHistory.length === 0) {
                        reviewList.innerHTML = `<div class="p-3 bg-white/5 rounded-xl text-slate-400 text-center text-xs">Belum ada jawaban yang tersimpan.</div>`;
                    } else {
                        reviewList.innerHTML = this.answersHistory.map((h, i) => `
                            <div class="p-3 rounded-xl border ${h.isCorrect ? 'bg-emerald-500/10 border-emerald-500/25' : 'bg-rose-500/10 border-rose-500/25'} space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="font-extrabold text-white text-xs leading-snug">Pos #${h.stationNum} (${h.stationName}): ${h.questionText}</span>
                                    <span class="shrink-0 text-[10px] px-2 py-0.5 rounded-full font-black ${h.isCorrect ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300'}">
                                        ${h.isCorrect ? '✓ Benar (+100 XP)' : '✗ Salah (0 XP)'}
                                    </span>
                                </div>
                                <div class="text-[11px] space-y-1">
                                    <div class="text-slate-300"><span class="text-slate-400">Jawabanmu:</span> <span class="font-bold ${h.isCorrect ? 'text-emerald-300' : 'text-rose-300'}">${h.userAnswer}</span></div>
                                    <div class="text-emerald-300 font-semibold"><span class="text-slate-400 font-normal">Kunci Jawaban:</span> ✓ ${h.correctAnswer}</div>
                                </div>
                                ${h.explanation ? `<div class="mt-1 pt-1.5 border-t border-white/5 text-[11px] text-slate-300 leading-relaxed"><span class="text-amber-300 font-semibold">Pembahasan:</span> ${h.explanation}</div>` : ''}
                            </div>
                        `).join('');
                    }
                }

                try {
                    confetti({
                        particleCount: 150,
                        spread: 100,
                        origin: { y: 0.5 }
                    });
                } catch (e) {}

                modal?.classList.remove('hidden');
                modal?.classList.add('flex');
            }

            render() {
                this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

                if (!this.assetsLoaded) {
                    this.ctx.fillStyle = '#10b981';
                    this.ctx.font = 'bold 16px sans-serif';
                    this.ctx.textAlign = 'center';
                    this.ctx.fillText('Memuat Peta Sekolah & Karakter 2D...', this.canvas.width / 2, this.canvas.height / 2);
                    return;
                }

                this.ctx.save();
                this.ctx.scale(this.camera.scale, this.camera.scale);
                this.ctx.translate(-this.camera.x, -this.camera.y);

                // 1. Draw Clean Map Background (referensi_baru.jpeg)
                if (this.images.map) {
                    this.ctx.drawImage(this.images.map, 0, 0, this.mapWidth, this.mapHeight);
                }

                // 2. Y-Sort All Entities (Player & Stations)
                const entities = [];

                this.stations.forEach(st => {
                    entities.push({
                        type: 'station',
                        y: st.y + 16,
                        station: st
                    });
                });

                entities.push({
                    type: 'player',
                    y: this.player.y
                });

                entities.sort((a, b) => a.y - b.y);

                // Render in Y-order
                entities.forEach(ent => {
                    if (ent.type === 'station') {
                        this.drawStation(ent.station);
                    } else if (ent.type === 'player') {
                        this.drawPlayer();
                    }
                });

                this.ctx.restore();
            }

            drawStation(st) {
                const easelImg = this.images.easel;
                const ex = Math.round(st.x - 16);
                const ey = Math.round(st.y - 16);

                if (easelImg) {
                    let row = 0;
                    if (st.solved) {
                        row = 2;
                    } else if (this.activeNearbyStation && this.activeNearbyStation.id === st.id) {
                        row = 1;
                    }
                    const col = Math.floor((performance.now() / 250) % 4);

                    this.ctx.drawImage(easelImg, col * 32, row * 32, 32, 32, ex, ey, 32, 32);
                } else {
                    this.ctx.fillStyle = st.solved ? '#10b981' : '#f59e0b';
                    this.ctx.beginPath();
                    this.ctx.arc(st.x, st.y, 8, 0, Math.PI * 2);
                    this.ctx.fill();
                }

                if (this.activeNearbyStation && this.activeNearbyStation.id === st.id) {
                    this.ctx.save();
                    this.ctx.lineWidth = 2;
                    this.ctx.font = 'bold 9px sans-serif';
                    this.ctx.textAlign = 'center';
                    const bounce = Math.sin(performance.now() / 150) * 3;
                    const tagY = ey - 8 + bounce;

                    this.ctx.fillStyle = 'rgba(15, 23, 42, 0.9)';
                    this.ctx.strokeStyle = '#1e293b';
                    this.ctx.fillRect(st.x - 30, tagY - 11, 60, 14);
                    this.ctx.strokeRect(st.x - 30, tagY - 11, 60, 14);

                    this.ctx.fillStyle = '#fde047';
                    this.ctx.fillText(st.solved ? 'Selesai ⭐' : '[E] Buka Soal', st.x, tagY);
                    this.ctx.restore();
                }
            }

            drawPlayer() {
                const charImg = this.images[this.player.avatarType] || this.images.boy;
                // Karakter berukuran 16x32 px. Titik tumpu kaki tepat di (player.x, player.y).
                const drawX = Math.round(this.player.x - 8);
                const drawY = Math.round(this.player.y - 30);

                if (charImg) {
                    // Spritesheet 128x128 (8 kolom x 4 baris, tiap frame 16x32)
                    // Baris 0: Down, Baris 1: Up, Baris 2: Right, Baris 3: Left
                    const frameX = (this.player.frame % 8) * 16;
                    const frameY = this.player.direction * 32;

                    this.ctx.drawImage(charImg, frameX, frameY, 16, 32, drawX, drawY, 16, 32);
                } else {
                    this.ctx.fillStyle = '#38bdf8';
                    this.ctx.fillRect(this.player.x - 6, this.player.y - 16, 12, 16);
                }

                // Label nama karakter melayang tepat di atas kepala
                this.ctx.save();
                this.ctx.font = 'bold 8px sans-serif';
                this.ctx.textAlign = 'center';
                const tagW = this.ctx.measureText(this.player.name).width + 8;
                this.ctx.fillStyle = 'rgba(15, 23, 42, 0.75)';
                this.ctx.fillRect(this.player.x - tagW / 2, drawY - 9, tagW, 11);
                this.ctx.fillStyle = '#ffffff';
                this.ctx.fillText(this.player.name, this.player.x, drawY - 1);
                this.ctx.restore();
            }

            gameLoop(timestamp) {
                const delta = Math.min((timestamp - this.lastTime) / 1000, 0.1);
                this.lastTime = timestamp;

                this.update(delta);
                this.render();

                requestAnimationFrame(this.gameLoop.bind(this));
            }
        }

        // Boot Game Engine on DOM ready
        document.addEventListener('DOMContentLoaded', () => {
            window.gameSchoolRpg = new SchoolRpgEngine();
            if (window.lucide) window.lucide.createIcons();
        });
    </script>

    <!-- Host Leaderboard & Controls (Tetap di pojok kanan atas khusus guru tanpa bentrok tombol lain) -->
    @include('game.partials.host-game-controls')
</body>
</html>
