@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Ular Tangga Kuis 100 Kotak';
    $currentUser = auth()->user();
    $pName = $playerName ?? ($currentUser->name ?? (session('student_name') ?? 'Pemain Siswa'));
    $isHost = (isset($room) && $currentUser && ($currentUser->id === ($room->teacher_id ?? $room->user_id ?? 0))) || ($currentUser && in_array($currentUser->role ?? '', ['guru', 'admin'])) || request('host') === '1' || (!empty($isHost) && $isHost === true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🐍 {{ $roomTitle }} - Ular Tangga Kuis 2D | SMP Quiz</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800;900&family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('assets/ular_tangga/favicon.png') }}">

    <!-- Tailwind CSS CDN Fallback & Lucide -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Canvas Confetti CDN -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    @include('partials.broadcasting-config')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * {
            box-sizing: border-box;
            user-select: none;
            -webkit-user-select: none;
            -webkit-tap-highlight-color: transparent;
        }
        body, html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: radial-gradient(circle at 50% 25%, #1e293b 0%, #0f172a 60%, #020617 100%);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #f8fafc;
        }
        .board-canvas {
            image-rendering: pixelated;
            image-rendering: crisp-edges;
        }
        .glass-panel {
            background: rgba(15, 23, 42, 0.88);
            backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.3);
            border-radius: 9999px;
        }
        @keyframes pulseGlow {
            0%, 100% { box-shadow: 0 0 15px rgba(16, 185, 129, 0.4); }
            50% { box-shadow: 0 0 25px rgba(16, 185, 129, 0.8); }
        }
        .glow-active {
            animation: pulseGlow 2s infinite;
        }

        /* Layout Grid & Board Sizing Presisi */
        .game-main-layout {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 20px;
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
            flex: 1;
            min-height: 0;
            padding: 4px 16px 12px;
            box-sizing: border-box;
        }

        #boardContainer {
            width: min(calc(100vh - 80px), calc(100vw - 360px), 800px);
            height: min(calc(100vh - 80px), calc(100vw - 360px), 800px);
            min-width: 320px;
            min-height: 320px;
            aspect-ratio: 1 / 1;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            border-radius: 24px;
            border: 4px solid rgba(51, 65, 85, 0.9);
            background: #0f172a;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.8), 0 0 35px rgba(30, 58, 138, 0.25);
            position: relative;
            box-sizing: border-box;
        }

        #boardCanvas {
            width: 100%;
            height: 100%;
            border-radius: 16px;
            display: block;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
        }

        .game-sidebar {
            width: 320px;
            min-width: 300px;
            max-width: 330px;
            height: min(calc(100vh - 80px), calc(100vw - 360px), 800px);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 12px;
            padding: 16px;
            border-radius: 24px;
            background: rgba(15, 23, 42, 0.94);
            border: 1.5px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(14px);
            box-sizing: border-box;
            overflow-y: auto;
        }

        @media (max-width: 1024px) {
            body, html {
                overflow-y: auto !important;
                height: auto !important;
                min-height: 100%;
            }
            .game-main-layout {
                flex-direction: column;
                align-items: center;
                justify-content: flex-start;
                padding: 10px 12px 32px;
                gap: 16px;
                overflow: visible;
                height: auto;
                flex: none;
            }
            #boardContainer {
                width: min(94vw, calc(100vh - 280px), 560px);
                height: min(94vw, calc(100vh - 280px), 560px);
                max-width: 560px;
                max-height: 560px;
            }
            .game-sidebar {
                width: min(94vw, 560px);
                max-width: 560px;
                height: auto;
                max-height: none;
            }
        }

        @media (max-width: 1279px) {
            header.top-hud-header {
                padding-left: 16px !important;
                padding-right: 16px !important;
                margin-top: 52px;
                justify-content: center;
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body class="relative w-screen h-screen flex flex-col items-center justify-between overflow-hidden bg-slate-950 text-slate-100" style="background: radial-gradient(circle at 50% 25%, #1e293b 0%, #0f172a 60%, #020617 100%);">

    <!-- Tombol Kembali Standar -->
    @include('game.partials.game-back-button')

    <!-- Kontrol Host/Guru jika aktif -->
    @if(!empty($isHost))
        @include('game.partials.host-game-controls')
    @endif

    <!-- Top Navigation HUD -->
    <header class="top-hud-header w-full max-w-[1560px] px-4 pt-2.5 pb-1 z-20 flex items-center justify-between gap-3 pointer-events-none" style="padding-left: 185px; @if(!empty($isHost)) padding-right: 430px; @endif">
        <div class="flex items-center gap-2.5 pointer-events-auto flex-wrap">
            <!-- Profil Murid -->
            <div class="glass-panel px-3 py-1.5 rounded-2xl flex items-center gap-2.5 shadow-lg border border-slate-700/70">
                <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center font-black text-white text-sm shadow">
                    🐍
                </div>
                <div class="leading-tight">
                    <div class="font-extrabold text-xs sm:text-sm text-white truncate max-w-[120px] sm:max-w-[160px] flex items-center gap-1.5">
                        <span>{{ $pName }}</span>
                        @if(!empty($room->sub_rooms_enabled) && !empty($room->arena_id))
                            <span class="px-1.5 py-0.2 rounded-md bg-cyan-500/20 text-cyan-300 border border-cyan-400/40 text-[9px] font-black">Arena {{ $room->arena_id }}</span>
                        @endif
                    </div>
                    <div class="text-[10px] text-amber-300 font-bold flex items-center gap-1">
                        <span id="hudScore">0 Poin</span>
                        <span class="text-slate-500">•</span>
                        <span id="hudPosition" class="text-emerald-400">Kotak 1</span>
                    </div>
                </div>
            </div>

            <!-- Progres Task Soal -->
            <div class="glass-panel px-3 py-1.5 rounded-2xl flex items-center gap-2.5 shadow-lg border border-slate-700/70">
                <div class="text-center">
                    <div class="text-[9px] uppercase font-bold text-slate-400">Target Soal</div>
                    <div id="hudTaskProgressText" class="text-xs font-black text-sky-300 font-mono">0 / 0 Soal</div>
                </div>
                <div class="w-16 sm:w-20 h-2 bg-slate-800 rounded-full overflow-hidden border border-slate-700">
                    <div id="hudTaskProgressBar" class="h-full bg-gradient-to-r from-sky-400 to-emerald-400 transition-all duration-300" style="width: 0%"></div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Game Board & Control Panel Layout -->
    <main class="game-main-layout z-10">
        
        <!-- Canvas Papan Ular Tangga -->
        <div id="boardContainer">
            <canvas id="boardCanvas" width="800" height="800"></canvas>
        </div>

        <!-- Panel Interaksi: Dadu & Papan Kontrol -->
        <aside class="game-sidebar">
            <!-- Header Status Giliran & Kontrol Audio/Aturan -->
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-700/70">
                <div class="flex items-center gap-2 min-w-0">
                    <span id="turnDotIndicator" class="w-3 h-3 rounded-full bg-emerald-400 glow-active inline-block shrink-0"></span>
                    <span id="turnPlayerName" class="font-extrabold text-sm text-white truncate">{{ $pName }}</span>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button id="toggleSoundBtn" type="button" title="Suara Efek" class="px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 active:scale-95 transition text-[11px] font-bold text-slate-200 flex items-center gap-1 border border-slate-700">
                        <span id="soundIcon">🔊</span>
                    </button>
                    <button id="openRulesBtn" type="button" title="Aturan Main" class="px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 active:scale-95 transition text-[11px] font-bold text-amber-300 flex items-center gap-1 border border-slate-700">
                        <span>📖</span>
                        <span>Aturan</span>
                    </button>
                    <span id="gameRoundBadge" class="text-[10px] font-bold px-2 py-1 rounded-lg bg-slate-800 text-slate-300 border border-slate-700">
                        #<span id="stepCounter">0</span>
                    </span>
                </div>
            </div>

            <!-- Area Lempar Dadu -->
            <div class="flex items-center justify-between gap-3 py-1 bg-slate-900/60 p-2.5 sm:p-3 rounded-2xl border border-slate-800">
                <div class="relative w-16 h-16 rounded-2xl bg-slate-950 border-2 border-slate-700 flex items-center justify-center overflow-hidden shadow-inner shrink-0">
                    <canvas id="diceCanvas" width="64" height="64" class="w-14 h-14"></canvas>
                </div>

                <div class="flex-1 flex flex-col gap-1">
                    <button id="rollDiceBtn"
                        class="w-full py-3 px-4 rounded-2xl bg-emerald-500 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-95 text-white font-black text-sm tracking-wide shadow-lg shadow-emerald-500/30 transition flex items-center justify-center gap-2 cursor-pointer border border-emerald-300/40"
                        style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%); color: #ffffff !important;">
                        <span class="text-base">🎲</span>
                        <span id="rollDiceLabel" class="text-white font-black drop-shadow-sm">LEMPAR DADU!</span>
                    </button>
                    <div class="text-[10px] text-center text-slate-400 font-medium">
                        Tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 font-mono">SPASI</kbd> atau <kbd class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 font-mono">ENTER</kbd>
                    </div>
                </div>
            </div>

            <!-- Status Gerbang Finish Kotak 100 -->
            <div id="finishGateCard" class="p-2 sm:p-2.5 rounded-2xl bg-slate-900/80 border border-slate-800 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="text-lg">🏁</span>
                    <div class="leading-tight">
                        <div class="text-[9px] uppercase font-bold text-slate-400">Gerbang Finish Kotak 100</div>
                        <div id="finishGateStatusText" class="text-xs font-black text-amber-300">Terkunci (Selesaikan Soal)</div>
                    </div>
                </div>
                <span id="finishGateLockBadge" class="text-[10px] font-extrabold px-2 py-0.5 rounded-md bg-amber-500/20 text-amber-300 border border-amber-400/40 shrink-0">🔒 Kunci</span>
            </div>

            <!-- Petunjuk Etape & Status Kotak -->
            <div class="bg-slate-900/80 rounded-2xl p-2.5 border border-slate-800 space-y-1.5">
                <div class="flex items-center justify-between text-xs font-bold text-slate-300">
                    <span>Posisi Pion:</span>
                    <span id="boxPositionText" class="text-amber-300 font-extrabold font-mono text-sm">Kotak 1</span>
                </div>
                <div class="text-[11px] text-slate-400 leading-tight" id="statusMessageText">
                    Lemparkan dadu untuk memulai langkahmu di papan 100 kotak!
                </div>
            </div>

            <!-- Log Aktivitas Terkini -->
            <div class="flex-1 flex flex-col min-h-[80px] max-h-[130px]">
                <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1 flex items-center justify-between">
                    <span>Aktivitas Game</span>
                    <span class="text-[9px] text-slate-500">Live</span>
                </div>
                <div id="activityLogBox" class="flex-1 overflow-y-auto custom-scrollbar space-y-1 pr-1 text-[11px] text-slate-300">
                    <div class="text-slate-400">🏁 Game dimulai. Capai kotak 100 dan selesaikan seluruh soal!</div>
                </div>
            </div>
        </aside>
    </main>

    <!-- Modal Aturan Permainan -->
    <div id="rulesModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
        <div class="glass-panel w-full max-w-md rounded-3xl p-5 text-white border-2 border-emerald-400/50 shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-700/80 pb-3 mb-3">
                <h3 class="font-extrabold text-base text-emerald-400 flex items-center gap-2">
                    <span>📖</span> Aturan Ular Tangga Kuis
                </h3>
                <button id="closeRulesBtn" class="w-8 h-8 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-bold">✕</button>
            </div>
            <div class="space-y-2.5 text-xs text-slate-300 leading-relaxed">
                <div class="p-2.5 rounded-xl bg-emerald-950/40 border border-emerald-500/40">
                    <span class="font-bold text-emerald-300">🪜 Kena Tangga:</span> Muncul soal kuis! Jawab benar = langsung naik ke puncak tangga (+100 Poin). Jawab salah = tetap di bawah.
                </div>
                <div class="p-2.5 rounded-xl bg-sky-950/40 border border-sky-500/40">
                    <span class="font-bold text-sky-300">⭐ Kotak Task:</span> Kotak bernomor khusus dengan tugas soal. Jawab benar = +100 Poin.
                </div>
                <div class="p-2.5 rounded-xl bg-rose-950/40 border border-rose-500/40">
                    <span class="font-bold text-rose-300">🐍 Kena Ular:</span> Langsung meluncur turun ke ekor ular tanpa soal!
                </div>
                <div class="p-2.5 rounded-xl bg-amber-950/40 border border-amber-500/40">
                    <span class="font-bold text-amber-300">🏁 Gerbang Garis Finish (Kotak 100):</span> Jika ada soal yang terlewati selama perjalanan, kamu wajib menyelesaikannya di gerbang finish sebelum dinyatakan selesai!
                </div>
            </div>
            <button id="okRulesBtn" class="w-full mt-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white font-black text-xs" style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%); color: #ffffff !important;">
                Mengerti & Lanjut Main
            </button>
        </div>
    </div>

    <!-- Modal Pertanyaan Kuis (Tangga / Kotak Task) -->
    <div id="quizModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/85 backdrop-blur-md p-4">
        <div class="glass-panel w-full max-w-xl rounded-3xl p-5 md:p-6 text-white border-2 border-emerald-400/60 shadow-2xl">
            <!-- Header Soal & Timer -->
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-700/80">
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="quizBadgeCategory" class="px-2.5 py-1 rounded-xl bg-emerald-500 text-white font-black text-xs shadow" style="background: #10b981; color: #ffffff !important;">
                        🪜 SOAL TANGGA
                    </span>
                    <span id="quizNumberTag" class="text-xs font-bold text-amber-300">
                        Soal #1 dari 10
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <span id="quizTimerText" class="font-mono font-bold text-xs text-sky-300">20s</span>
                </div>
            </div>

            <!-- Timer Progress Bar -->
            <div class="w-full h-2 bg-slate-900 rounded-full overflow-hidden border border-slate-700 mb-4">
                <div id="quizTimerBar" class="h-full bg-gradient-to-r from-emerald-400 via-amber-400 to-rose-500 transition-all duration-200" style="width: 100%"></div>
            </div>

            <!-- Pertanyaan Teks -->
            <h3 id="quizQuestionText" class="text-sm md:text-base font-extrabold text-white leading-snug mb-4 p-3.5 rounded-2xl bg-slate-900/90 border border-slate-700/80">
                Memuat pertanyaan kuis...
            </h3>

            <!-- Opsi Jawaban Grid -->
            <div id="quizOptionsGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mb-3"></div>

            <!-- Feedback Jawaban -->
            <div id="quizFeedbackBox" class="hidden py-2 px-3.5 rounded-2xl text-xs font-extrabold text-center mb-3"></div>

            <!-- Tombol Lanjut -->
            <button id="quizNextBtn" class="hidden w-full py-3 rounded-2xl bg-emerald-500 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-white font-black text-sm transition transform active:scale-95 shadow-lg shadow-emerald-500/30 border border-emerald-300/40" style="background: linear-gradient(135deg, #10b981 0%, #0d9488 100%); color: #ffffff !important;">
                Lanjutkan Perjalanan ➔
            </button>
        </div>
    </div>

    <!-- Modal Ujian Gerbang Finish (Jika ada soal yang terlewati) -->
    <div id="finishGateModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/90 backdrop-blur-md p-4">
        <div class="glass-panel w-full max-w-xl rounded-3xl p-6 text-white border-2 border-amber-400/80 shadow-2xl text-center">
            <div class="w-16 h-16 rounded-2xl bg-amber-500/20 border-2 border-amber-400 text-amber-300 flex items-center justify-center text-3xl mx-auto mb-3 shadow-lg">
                🏁
            </div>
            <h2 class="text-xl md:text-2xl font-black text-white">
                Gerbang Garis Finish (Kotak 100)
            </h2>
            <p class="text-xs md:text-sm text-slate-300 mt-1.5 max-w-md mx-auto leading-relaxed">
                Kamu telah mencapai Garis Finish! Namun masih ada <span id="unansweredCountBadge" class="text-amber-300 font-extrabold font-mono">0 Soal</span> yang terlewati selama di papan.
            </p>

            <div class="my-4 p-3 rounded-2xl bg-slate-900/90 border border-slate-700 text-xs text-slate-300">
                Selesaikan seluruh soal sisa ini satu per satu untuk membuka Gerbang Finish dan mencatatkan skor akhirmu!
            </div>

            <button id="startFinishGateQuizBtn" class="w-full py-3.5 rounded-2xl bg-amber-500 bg-gradient-to-r from-amber-500 via-amber-600 to-amber-700 hover:from-amber-400 hover:to-amber-600 text-white font-black text-sm tracking-wide shadow-xl shadow-amber-500/40 transition transform active:scale-95 border border-amber-300/40" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%); color: #ffffff !important;">
                Mulai Selesaikan Soal Terlewati ➔
            </button>
        </div>
    </div>

    <!-- Modal Hasil Evaluasi Belajar Khusus Murid -->
    @include('partials.game.student-evaluation-modal')

    <!-- Script Game Engine Ular Tangga Kuis -->
    <script>
        /* ================= 1. KONFIGURASI SOAL & DATABASE ================= */
        const DEFAULT_SMP_QUESTIONS = [
            { q: 'Organ pernapasan manusia yang berfungsi sebagai tempat pertukaran oksigen dan karbon dioksida adalah...', options: ['A. Trakea', 'B. Alveolus', 'C. Bronkus', 'D. Faring'], correct: 1, explanation: 'Alveolus merupakan kantung udara tipis tempat difusi O2 dan CO2.' },
            { q: 'Sebuah segitiga siku-siku memiliki alas 6 cm dan tinggi 8 cm. Berapakah panjang sisi miringnya?', options: ['A. 10 cm', 'B. 12 cm', 'C. 14 cm', 'D. 15 cm'], correct: 0, explanation: 'Gunakan teorema Pythagoras: c = √(6² + 8²) = √(36 + 64) = √100 = 10 cm.' },
            { q: 'Zat makanan yang berfungsi sebagai penghasil energi utama bagi tubuh adalah...', options: ['A. Protein', 'B. Karbohidrat', 'C. Lemak', 'D. Vitamin'], correct: 1, explanation: 'Karbohidrat dipecah menjadi glukosa yang menjadi sumber energi primer sel.' },
            { q: 'Gaya tarik gravitasi bumi yang bekerja pada suatu benda disebut...', options: ['A. Massa', 'B. Berat', 'C. Volume', 'D. Tekanan'], correct: 1, explanation: 'Berat (W) adalah hasil kali massa dengan percepatan gravitasi (W = m x g).' },
            { q: 'Berikut ini yang termasuk perubahan kimia dalam kehidupan sehari-hari adalah...', options: ['A. Es mencair', 'B. Air mendidih', 'C. Besi berkarat', 'D. Lilin meleleh'], correct: 2, explanation: 'Besi berkarat menghasilkan zat baru berupa oksida besi (Fe2O3).' },
            { q: 'Suku ke-10 dari barisan aritmetika 3, 7, 11, 15, ... adalah...', options: ['A. 35', 'B. 39', 'C. 43', 'D. 47'], correct: 1, explanation: 'Rumus Un = a + (n - 1)b. U10 = 3 + (9 x 4) = 3 + 36 = 39.' },
            { q: 'Bagian mikroskop yang berfungsi untuk mengatur fokus bayangan secara halus adalah...', options: ['A. Makrometer', 'B. Mikrometer', 'C. Diafragma', 'D. Revolver'], correct: 1, explanation: 'Mikrometer (pemutar halus) mengatur ketajaman bayangan objek secara presisi.' },
            { q: 'Hasil dari 5² x 5⁴ : 5³ adalah...', options: ['A. 5²', 'B. 5³', 'C. 5⁴', 'D. 5⁵'], correct: 1, explanation: 'Eksponen: 5^(2 + 4 - 3) = 5³ = 125.' },
            { q: 'Hubungan antara lebah madu dengan bunga merupakan contoh simbiosis...', options: ['A. Parasitisme', 'B. Komensalisme', 'C. Mutualisme', 'D. Amensalisme'], correct: 2, explanation: 'Mutualisme: lebah mendapat nektar dan bunga terbantu dalam penyerbukan.' },
            { q: 'Persamaan 2x + 7 = 19 memiliki nilai x sama dengan...', options: ['A. 4', 'B. 5', 'C. 6', 'D. 7'], correct: 2, explanation: '2x = 19 - 7 = 12, sehingga x = 12 / 2 = 6.' }
        ];

        const RAW_SERVER_QUESTIONS = @json($questions ?? []);
        let QUESTIONS = [];

        if (Array.isArray(RAW_SERVER_QUESTIONS) && RAW_SERVER_QUESTIONS.length > 0) {
            QUESTIONS = RAW_SERVER_QUESTIONS.map((q, idx) => {
                const qText = q.pertanyaan || q.question || q.soal || q.q || `Soal #${idx + 1}`;
                let rawOptions = q.options || q.pilihan || ['A', 'B', 'C', 'D'];
                let options = Array.isArray(rawOptions) ? rawOptions.map(opt => (typeof opt === 'object' && opt !== null) ? (opt.teks || opt.text || '') : String(opt)) : ['A', 'B', 'C', 'D'];
                let correctIdx = 0;

                if (typeof q.correct === 'number') correctIdx = q.correct;
                else if (typeof q.jawaban === 'number') correctIdx = q.jawaban;
                else if (typeof q.answer === 'number') correctIdx = q.answer;
                else if (Array.isArray(q.pilihan)) {
                    const bIdx = q.pilihan.findIndex(p => p && (p.benar || p.is_correct));
                    if (bIdx >= 0) correctIdx = bIdx;
                } else if (typeof q.correct_answer === 'string') {
                    const ch = q.correct_answer.trim().toUpperCase().charCodeAt(0);
                    if (ch >= 65 && ch <= 69) correctIdx = ch - 65;
                }

                return {
                    id: idx,
                    q: qText,
                    options: options.length >= 2 ? options : ['A. Opsi A', 'B. Opsi B', 'C. Opsi C', 'D. Opsi D'],
                    correct: correctIdx,
                    explanation: q.explanation || q.pembahasan || '',
                    answered: false,
                    isCorrect: false,
                    selectedOption: null
                };
            });
        }

        if (!QUESTIONS.length) {
            QUESTIONS = DEFAULT_SMP_QUESTIONS.map((q, idx) => ({
                id: idx,
                ...q,
                answered: false,
                isCorrect: false,
                selectedOption: null
            }));
        }

        const TOTAL_QUESTIONS = QUESTIONS.length;
        const ROOM_CODE = "{{ $roomCode }}";
        const IS_HOST = {{ $isHost ? 'true' : 'false' }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        /* ================= 2. KONFIGURASI TANGGA, ULAR & KOTAK TASK ================= */
        // Jumlah tangga disesuaikan (2-3 tangga strategis) agar tidak melewatkan terlalu banyak papan
        const LADDER_CANDIDATES = [
            { from: 8, to: 30 },
            { from: 28, to: 65 },
            { from: 58, to: 77 }
        ];
        
        const numLadders = Math.min(3, Math.max(1, TOTAL_QUESTIONS >= 3 ? 3 : TOTAL_QUESTIONS - 1));
        const LADDERS = {};
        for (let i = 0; i < numLadders; i++) {
            const l = LADDER_CANDIDATES[i];
            LADDERS[l.from] = l.to;
        }

        // Konfigurasi ular standar
        const SNAKES = {
            17: 7,
            54: 34,
            62: 19,
            87: 24,
            93: 73,
            99: 78
        };

        // Kotak Task Soal: Jumlah task = TOTAL_QUESTIONS - jumlah tangga
        const numTasks = Math.max(0, TOTAL_QUESTIONS - numLadders);
        const TASK_CANDIDATES = [12, 21, 36, 45, 50, 68, 75, 83, 91, 95, 14, 25, 41, 60, 80];
        const TASK_SQUARES = {};
        let questionAssignIndex = 0;

        // Petakan soal untuk setiap dasar tangga
        const LADDER_QUESTION_MAP = {};
        Object.keys(LADDERS).forEach((f) => {
            if (questionAssignIndex < TOTAL_QUESTIONS) {
                LADDER_QUESTION_MAP[+f] = questionAssignIndex;
                questionAssignIndex++;
            }
        });

        // Petakan sisa soal ke kotak task bernomor
        const ladderStarts = Object.keys(LADDERS).map(Number);
        const ladderEnds = Object.values(LADDERS);
        const snakeStarts = Object.keys(SNAKES).map(Number);
        const snakeEnds = Object.values(SNAKES);

        let taskCreated = 0;
        for (const candidate of TASK_CANDIDATES) {
            if (taskCreated >= numTasks || questionAssignIndex >= TOTAL_QUESTIONS) break;
            if (!ladderStarts.includes(candidate) && !ladderEnds.includes(candidate) &&
                !snakeStarts.includes(candidate) && !snakeEnds.includes(candidate) &&
                candidate !== 1 && candidate !== 100) {
                TASK_SQUARES[candidate] = questionAssignIndex;
                questionAssignIndex++;
                taskCreated++;
            }
        }

        /* ================= 3. AUDIO SOUND EFFECTS (SYNTHESIZER) ================= */
        const SoundFX = {
            actx: null,
            soundOn: true,
            init() {
                if (!this.actx) {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) this.actx = new AudioCtx();
                }
            },
            playTone(freq, duration = 0.12, type = 'sine', vol = 0.12, slideTo = null) {
                if (!this.soundOn) return;
                try {
                    this.init();
                    if (!this.actx) return;
                    if (this.actx.state === 'suspended') this.actx.resume();

                    const osc = this.actx.createOscillator();
                    const gain = this.actx.createGain();
                    osc.type = type;
                    osc.frequency.setValueAtTime(freq, this.actx.currentTime);
                    if (slideTo) {
                        osc.frequency.exponentialRampToValueAtTime(slideTo, this.actx.currentTime + duration);
                    }
                    gain.gain.setValueAtTime(vol, this.actx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.0001, this.actx.currentTime + duration);
                    osc.connect(gain);
                    gain.connect(this.actx.destination);
                    osc.start();
                    osc.stop(this.actx.currentTime + duration + 0.02);
                } catch (e) {}
            },
            tick() { this.playTone(520, 0.05, 'square', 0.04); },
            hop() { this.playTone(380, 0.08, 'triangle', 0.09, 540); },
            correct() {
                [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => {
                    setTimeout(() => this.playTone(f, 0.14, 'triangle', 0.12), i * 85);
                });
            },
            wrong() { this.playTone(200, 0.35, 'sawtooth', 0.11, 90); },
            climb() { this.playTone(320, 0.85, 'triangle', 0.12, 880); },
            slide() { this.playTone(680, 1.0, 'sawtooth', 0.08, 130); },
            win() {
                [523, 659, 784, 1047, 784, 1047, 1319].forEach((f, i) => {
                    setTimeout(() => this.playTone(f, 0.2, 'square', 0.09), i * 120);
                });
            }
        };

        /* ================= 4. CANVAS ENGINE & ASSET LOADER ================= */
        const CELL = 80;
        const GRID_N = 10;
        const BOARD_SIZE = CELL * GRID_N;

        const IMG = {};
        function loadAsset(key, src) {
            return new Promise((resolve) => {
                const img = new Image();
                img.onload = () => { IMG[key] = img; resolve(true); };
                img.onerror = () => { IMG[key] = null; resolve(false); };
                img.src = src;
            });
        }

        async function loadAllAssets() {
            const list = [
                ['tiles', "{{ asset('assets/ular_tangga/tileset.png') }}"],
                ['ladder', "{{ asset('assets/ular_tangga/sprites/ladder_segment.png') }}"],
                ['dice', "{{ asset('assets/ular_tangga/sprites/dice.png') }}"],
                ['pawn_red', "{{ asset('assets/ular_tangga/sprites/pawn_red.png') }}"],
                ['pawn_blue', "{{ asset('assets/ular_tangga/sprites/pawn_blue.png') }}"],
                ['head_purple', "{{ asset('assets/ular_tangga/sprites/snakes/head_purple.png') }}"],
                ['body_purple_a', "{{ asset('assets/ular_tangga/sprites/snakes/body_purple_a.png') }}"],
                ['body_purple_b', "{{ asset('assets/ular_tangga/sprites/snakes/body_purple_b.png') }}"],
                ['head_red', "{{ asset('assets/ular_tangga/sprites/snakes/head_red.png') }}"],
                ['body_red_a', "{{ asset('assets/ular_tangga/sprites/snakes/body_red_a.png') }}"],
                ['body_red_b', "{{ asset('assets/ular_tangga/sprites/snakes/body_red_b.png') }}"],
                ['head_blue', "{{ asset('assets/ular_tangga/sprites/snakes/head_blue.png') }}"],
                ['body_blue_a', "{{ asset('assets/ular_tangga/sprites/snakes/body_blue_a.png') }}"],
                ['body_blue_b', "{{ asset('assets/ular_tangga/sprites/snakes/body_blue_b.png') }}"],
                ['head_orange', "{{ asset('assets/ular_tangga/sprites/snakes/head_orange.png') }}"],
                ['body_orange_a', "{{ asset('assets/ular_tangga/sprites/snakes/body_orange_a.png') }}"],
                ['body_orange_b', "{{ asset('assets/ular_tangga/sprites/snakes/body_orange_b.png') }}"],
                ['head_teal', "{{ asset('assets/ular_tangga/sprites/snakes/head_teal.png') }}"],
                ['body_teal_a', "{{ asset('assets/ular_tangga/sprites/snakes/body_teal_a.png') }}"],
                ['body_teal_b', "{{ asset('assets/ular_tangga/sprites/snakes/body_teal_b.png') }}"]
            ];
            await Promise.all(list.map(([k, s]) => loadAsset(k, s)));
        }

        function cellXY(n) {
            const i = n - 1;
            const row = Math.floor(i / GRID_N);
            const c = i % GRID_N;
            const col = (row % 2 === 0) ? c : (GRID_N - 1 - c);
            return {
                x: col * CELL + CELL / 2,
                y: (GRID_N - 1 - row) * CELL + CELL / 2,
                col,
                row
            };
        }

        // Palet warna ular dengan kontras tinggi (tanpa hijau) agar tidak nabrak rumput
        const SNAKE_COLORS = ['purple', 'red', 'blue', 'orange', 'teal'];
        const SNAKE_LIST = Object.entries(SNAKES).map(([h, t], i) => {
            const a = cellXY(+h), b = cellXY(t);
            const len = Math.hypot(b.x - a.x, b.y - a.y);
            return {
                head: +h,
                tail: t,
                a,
                b,
                len,
                color: SNAKE_COLORS[i % SNAKE_COLORS.length],
                waves: Math.max(2, Math.round(len / 110)),
                amp: (i % 2 ? -1 : 1) * Math.min(28, 14 + len / 16)
            };
        });
        const SNAKE_BY_HEAD = {};
        SNAKE_LIST.forEach(s => SNAKE_BY_HEAD[s.head] = s);

        function snakePoint(s, t) {
            const dx = s.b.x - s.a.x, dy = s.b.y - s.a.y;
            const nx = -dy / s.len, ny = dx / s.len;
            const env = Math.min(1, Math.sin(Math.PI * t) * 1.8);
            const off = s.amp * Math.sin(2 * Math.PI * s.waves * t) * env;
            return { x: s.a.x + dx * t + nx * off, y: s.a.y + dy * t + ny * off };
        }

        function drawLadder(ctx, from, to) {
            const a = cellXY(from), b = cellXY(to);
            const dx = b.x - a.x, dy = b.y - a.y;
            const len0 = Math.hypot(dx, dy);
            const trim = 14;
            const len = len0 - trim * 2;
            const n = Math.max(3, Math.round(len / 36));
            const segH = len / n;
            const w = 46;

            ctx.save();
            ctx.translate(a.x + (dx / len0) * trim, a.y + (dy / len0) * trim);
            ctx.rotate(Math.atan2(dy, dx) + Math.PI / 2);
            ctx.shadowColor = 'rgba(0,0,0,0.55)';
            ctx.shadowBlur = 8;
            ctx.shadowOffsetX = 3;
            ctx.shadowOffsetY = 4;

            if (IMG.ladder) {
                for (let i = 0; i < n; i++) {
                    ctx.drawImage(IMG.ladder, -w / 2, -(i + 1) * segH, w, segH + 1);
                }
            } else {
                ctx.strokeStyle = '#d97706';
                ctx.lineWidth = 6;
                ctx.beginPath();
                ctx.moveTo(-18, 0); ctx.lineTo(-18, -len);
                ctx.moveTo(18, 0); ctx.lineTo(18, -len);
                ctx.stroke();
                ctx.lineWidth = 3.5;
                for (let i = 1; i < n; i++) {
                    ctx.beginPath();
                    ctx.moveTo(-18, -i * segH); ctx.lineTo(18, -i * segH);
                    ctx.stroke();
                }
            }
            ctx.restore();
        }

        function drawSnake(ctx, s) {
            const K = Math.max(12, Math.floor(s.len / 8));
            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,0.5)';
            ctx.shadowBlur = 7;
            ctx.shadowOffsetX = 3;
            ctx.shadowOffsetY = 4;

            for (let i = K; i >= 1; i--) {
                const t = i / K;
                const p = snakePoint(s, t);
                const r = 8 + (21 - 8) * (1 - t);
                const bodyImg = IMG[`body_${s.color}_${Math.floor(i / 2) % 2 ? 'b' : 'a'}`] || IMG[`body_${s.color}_a`];
                if (bodyImg) {
                    ctx.drawImage(bodyImg, p.x - r, p.y - r, r * 2, r * 2);
                } else {
                    ctx.fillStyle = s.color === 'red' ? '#ef4444' : (s.color === 'orange' ? '#f97316' : (s.color === 'purple' ? '#a855f7' : '#3b82f6'));
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, r, 0, Math.PI * 2);
                    ctx.fill();
                }
            }

            const p0 = snakePoint(s, 0), p1 = snakePoint(s, 0.05);
            ctx.translate(p0.x, p0.y);
            ctx.rotate(Math.atan2(p0.y - p1.y, p0.x - p1.x) + Math.PI / 2);
            const headImg = IMG['head_' + s.color];
            if (headImg) {
                ctx.drawImage(headImg, -28, -28, 56, 56);
            } else {
                ctx.fillStyle = '#dc2626';
                ctx.beginPath();
                ctx.arc(0, 0, 20, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.restore();
        }

        function roundRect(ctx, x, y, width, height, radius) {
            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.lineTo(x + width - radius, y);
            ctx.quadraticCurveTo(x + width, y, x + width, y + radius);
            ctx.lineTo(x + width, y + height - radius);
            ctx.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
            ctx.lineTo(x + radius, y + height);
            ctx.quadraticCurveTo(x, y + height, x, y + height - radius);
            ctx.lineTo(x, y + radius);
            ctx.quadraticCurveTo(x, y, x + radius, y);
            ctx.closePath();
        }

        let boardLayer = null;
        function buildBoardLayer() {
            const c = document.createElement('canvas');
            c.width = c.height = BOARD_SIZE;
            const ctx = c.getContext('2d');
            const SRC_TILE_SIZE = 64;

            for (let n = 1; n <= 100; n++) {
                const { x, y, col, row } = cellXY(n);
                const tx = x - CELL / 2, ty = y - CELL / 2;

                const isDark = (row + col) % 2 === 1;

                if (IMG.tiles) {
                    const baseTileIdx = isDark ? 1 : 0;
                    ctx.drawImage(IMG.tiles, (baseTileIdx % 4) * SRC_TILE_SIZE, Math.floor(baseTileIdx / 4) * SRC_TILE_SIZE, SRC_TILE_SIZE, SRC_TILE_SIZE, tx, ty, CELL, CELL);

                    if (n === 1) {
                        ctx.drawImage(IMG.tiles, 2 * SRC_TILE_SIZE, 0, SRC_TILE_SIZE, SRC_TILE_SIZE, tx, ty, CELL, CELL);
                    } else if (n === 100) {
                        ctx.drawImage(IMG.tiles, 3 * SRC_TILE_SIZE, 0, SRC_TILE_SIZE, SRC_TILE_SIZE, tx, ty, CELL, CELL);
                    } else if (LADDERS[n]) {
                        ctx.drawImage(IMG.tiles, 0, 1 * SRC_TILE_SIZE, SRC_TILE_SIZE, SRC_TILE_SIZE, tx, ty, CELL, CELL);
                    } else if (SNAKES[n]) {
                        ctx.drawImage(IMG.tiles, 1 * SRC_TILE_SIZE, 1 * SRC_TILE_SIZE, SRC_TILE_SIZE, SRC_TILE_SIZE, tx, ty, CELL, CELL);
                    }
                } else {
                    ctx.fillStyle = (n === 1) ? '#059669' : (n === 100 ? '#dc2626' : (isDark ? '#1e293b' : '#334155'));
                    ctx.fillRect(tx, ty, CELL, CELL);
                }

                // Garis batas ubin halus agar setiap petak terdefinisi tajam
                ctx.strokeStyle = 'rgba(0, 0, 0, 0.18)';
                ctx.lineWidth = 1;
                ctx.strokeRect(tx, ty, CELL, CELL);

                // 1. Badge Pill Nomor Kotak (Pojok Kiri Atas) - Kontras tinggi, tidak nabrak rumput
                const isStart = (n === 1);
                const isFinish = (n === 100);
                const label = isStart ? 'START 🏁' : (isFinish ? 'FINISH 🏆' : String(n));

                ctx.save();
                ctx.font = '800 11.5px "Plus Jakarta Sans", sans-serif';
                const textWidth = ctx.measureText(label).width;
                const pillW = Math.max(22, textWidth + 10);
                const pillH = 18;
                const pillX = tx + 4;
                const pillY = ty + 4;

                ctx.fillStyle = isStart ? 'rgba(5, 150, 105, 0.95)' : (isFinish ? 'rgba(220, 38, 38, 0.95)' : 'rgba(15, 23, 42, 0.88)');
                roundRect(ctx, pillX, pillY, pillW, pillH, 5);
                ctx.fill();

                ctx.strokeStyle = isStart ? '#34d399' : (isFinish ? '#f87171' : 'rgba(255, 255, 255, 0.28)');
                ctx.lineWidth = 1;
                ctx.stroke();

                ctx.fillStyle = '#ffffff';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(label, pillX + pillW / 2, pillY + pillH / 2 + 0.5);
                ctx.restore();

                // 2. Badge Pill Penanda Dasar Tangga (Bawah) - Emas/Amber solid, kontras tinggi
                if (LADDERS[n]) {
                    const top = LADDERS[n];
                    ctx.save();
                    const badgeW = CELL - 10;
                    const badgeH = 18;
                    const bx = tx + 5;
                    const by = ty + CELL - badgeH - 5;

                    ctx.fillStyle = 'rgba(15, 23, 42, 0.92)';
                    roundRect(ctx, bx, by, badgeW, badgeH, 6);
                    ctx.fill();
                    ctx.strokeStyle = '#f59e0b';
                    ctx.lineWidth = 1.5;
                    ctx.stroke();

                    ctx.font = '800 9.5px "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = '#fbbf24';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(`🪜 Naik #${top}`, bx + badgeW / 2, by + badgeH / 2);
                    ctx.restore();
                }

                // 3. Badge Pill Penanda Kepala Ular (Bawah) - Rose/Merah solid
                if (SNAKES[n]) {
                    const tail = SNAKES[n];
                    ctx.save();
                    const badgeW = CELL - 10;
                    const badgeH = 18;
                    const bx = tx + 5;
                    const by = ty + CELL - badgeH - 5;

                    ctx.fillStyle = 'rgba(15, 23, 42, 0.92)';
                    roundRect(ctx, bx, by, badgeW, badgeH, 6);
                    ctx.fill();
                    ctx.strokeStyle = '#f43f5e';
                    ctx.lineWidth = 1.5;
                    ctx.stroke();

                    ctx.font = '800 9.5px "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = '#fda4af';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(`🐍 Turun #${tail}`, bx + badgeW / 2, by + badgeH / 2);
                    ctx.restore();
                }

                // 4. Badge Pill Penanda Kotak Task Kuis (Bawah) - Sky Blue solid, kontras tinggi
                if (TASK_SQUARES[n] !== undefined) {
                    ctx.save();
                    const badgeW = CELL - 10;
                    const badgeH = 18;
                    const bx = tx + 5;
                    const by = ty + CELL - badgeH - 5;

                    ctx.fillStyle = 'rgba(15, 23, 42, 0.92)';
                    roundRect(ctx, bx, by, badgeW, badgeH, 6);
                    ctx.fill();
                    ctx.strokeStyle = '#38bdf8';
                    ctx.lineWidth = 1.5;
                    ctx.stroke();

                    ctx.font = '800 9.5px "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = '#7dd3fc';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText('⭐ Task Soal', bx + badgeW / 2, by + badgeH / 2);
                    ctx.restore();
                }
            }

            // Gambar Tangga dan Ular di atas lantai ubin
            Object.entries(LADDERS).forEach(([f, t]) => drawLadder(ctx, +f, t));
            SNAKE_LIST.forEach((s) => drawSnake(ctx, s));

            boardLayer = c;
        }

        /* ================= 5. STATE GAME & SIMULASI PION ================= */
        const state = {
            player: {
                name: "{{ $pName }}",
                pos: 1,
                x: 0,
                y: 0,
                hop: 0,
                score: 0,
                right: 0,
                wrong: 0,
                answersRecord: []
            },
            busy: false,
            gameOver: false,
            diceValue: 1,
            stepCount: 0,
            activeHighlight: 0
        };

        const canvas = document.getElementById('boardCanvas');
        const ctx = canvas.getContext('2d');
        const diceCanvas = document.getElementById('diceCanvas');
        const dctx = diceCanvas.getContext('2d');

        function pawnCoords(pos) {
            const c = cellXY(pos);
            return { x: c.x, y: c.y };
        }

        function tween(ms, fn) {
            return new Promise((res) => {
                const t0 = performance.now();
                function step(now) {
                    const t = Math.min(1, (now - t0) / ms);
                    fn(t);
                    if (t < 1) requestAnimationFrame(step);
                    else res();
                }
                requestAnimationFrame(step);
            });
        }

        async function hopPawnTo(pos) {
            const a = { x: state.player.x, y: state.player.y };
            const b = pawnCoords(pos);
            SoundFX.hop();
            await tween(190, (t) => {
                state.player.x = a.x + (b.x - a.x) * t;
                state.player.y = a.y + (b.y - a.y) * t;
                state.player.hop = Math.sin(Math.PI * t) * 14;
            });
            state.player.hop = 0;
        }

        async function glidePawnTo(pos, ms) {
            const a = { x: state.player.x, y: state.player.y };
            const b = pawnCoords(pos);
            await tween(ms, (t) => {
                const e = t * t * (3 - 2 * t);
                state.player.x = a.x + (b.x - a.x) * e;
                state.player.y = a.y + (b.y - a.y) * e;
                state.player.hop = Math.sin(Math.PI * t) * 6;
            });
            state.player.hop = 0;
        }

        async function slideDownSnake(s) {
            SoundFX.slide();
            await tween(1250, (t) => {
                const pt = snakePoint(s, t * t * (3 - 2 * t));
                state.player.x = pt.x;
                state.player.y = pt.y;
                state.player.hop = 0;
            });
        }

        function drawDice(num) {
            dctx.clearRect(0, 0, 64, 64);
            if (IMG.dice) {
                dctx.drawImage(IMG.dice, (num - 1) * 64, 0, 64, 64, 0, 0, 64, 64);
            } else {
                dctx.fillStyle = '#ffffff';
                dctx.roundRect(4, 4, 56, 56, 12);
                dctx.fill();
                dctx.fillStyle = '#0f172a';
                dctx.font = 'bold 24px sans-serif';
                dctx.textAlign = 'center';
                dctx.textBaseline = 'middle';
                dctx.fillText(num, 32, 32);
            }
        }

        async function rollDiceAnimation() {
            const final = 1 + Math.floor(Math.random() * 6);
            for (let i = 0; i < 9; i++) {
                drawDice(1 + Math.floor(Math.random() * 6));
                SoundFX.tick();
                await new Promise(r => setTimeout(r, 55 + i * 10));
            }
            drawDice(final);
            state.diceValue = final;
            return final;
        }

        function renderScene() {
            ctx.clearRect(0, 0, BOARD_SIZE, BOARD_SIZE);
            if (boardLayer) {
                ctx.drawImage(boardLayer, 0, 0);
            }

            // Highlight ubin tujuan
            if (state.activeHighlight) {
                const c = cellXY(state.activeHighlight);
                ctx.save();
                ctx.strokeStyle = '#facc15';
                ctx.lineWidth = 4;
                ctx.shadowColor = 'rgba(250, 204, 21, 0.6)';
                ctx.shadowBlur = 10;
                ctx.strokeRect(c.x - CELL / 2 + 2, c.y - CELL / 2 + 2, CELL - 4, CELL - 4);
                ctx.restore();
            }

            // Gambar pion pemain
            const p = state.player;
            ctx.save();
            // Bayangan kontak tanah pion (agar pion tidak melayang)
            ctx.fillStyle = 'rgba(0, 0, 0, 0.42)';
            ctx.beginPath();
            ctx.ellipse(p.x, p.y + 14, 16, 7, 0, 0, Math.PI * 2);
            ctx.fill();

            const pawnImg = IMG.pawn_red || IMG.pawn_blue;
            if (pawnImg) {
                const pw = pawnImg.width * 0.95;
                const ph = pawnImg.height * 0.95;
                ctx.drawImage(pawnImg, p.x - pw / 2, p.y + 16 - ph - p.hop, pw, ph);
            } else {
                ctx.fillStyle = '#ef4444';
                ctx.beginPath();
                ctx.arc(p.x, p.y - p.hop, 16, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 3;
                ctx.stroke();
            }
            ctx.restore();

            requestAnimationFrame(renderScene);
        }

        function updateUI() {
            document.getElementById('hudScore').textContent = `${state.player.score} Poin`;
            document.getElementById('hudPosition').textContent = `Kotak ${state.player.pos}`;
            document.getElementById('boxPositionText').textContent = `Kotak ${state.player.pos}`;
            document.getElementById('stepCounter').textContent = state.stepCount;

            const answeredCount = QUESTIONS.filter(q => q.answered).length;
            document.getElementById('hudTaskProgressText').textContent = `${answeredCount} / ${TOTAL_QUESTIONS} Soal`;
            const pct = Math.round((answeredCount / TOTAL_QUESTIONS) * 100);
            document.getElementById('hudTaskProgressBar').style.width = `${pct}%`;

            const rollBtn = document.getElementById('rollDiceBtn');
            rollBtn.disabled = state.busy || state.gameOver;
            if (rollBtn.disabled) {
                rollBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                rollBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }

            const finishGateText = document.getElementById('finishGateStatusText');
            const finishGateLock = document.getElementById('finishGateLockBadge');
            const finishGatePill = document.getElementById('finishGateStatusPill');

            if (answeredCount >= TOTAL_QUESTIONS) {
                if (finishGateText) {
                    finishGateText.textContent = 'TERBUKA! Siap Menang';
                    finishGateText.className = 'text-xs font-black text-emerald-400';
                }
                if (finishGateLock) {
                    finishGateLock.textContent = '🔓 Terbuka';
                    finishGateLock.className = 'text-[10px] font-extrabold px-2 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 border border-emerald-400/40 shrink-0';
                }
                if (finishGatePill) {
                    finishGatePill.className = 'glass-panel px-3 py-1 rounded-xl text-[11px] font-extrabold text-emerald-300 flex items-center gap-1.5 border border-emerald-400 shadow';
                }
            } else {
                const sisa = TOTAL_QUESTIONS - answeredCount;
                if (finishGateText) {
                    finishGateText.textContent = `Terkunci (${sisa} Sisa Soal)`;
                    finishGateText.className = 'text-xs font-black text-amber-300';
                }
                if (finishGateLock) {
                    finishGateLock.textContent = '🔒 Kunci';
                    finishGateLock.className = 'text-[10px] font-extrabold px-2 py-0.5 rounded-md bg-amber-500/20 text-amber-300 border border-amber-400/40 shrink-0';
                }
                if (finishGatePill) {
                    finishGatePill.className = 'glass-panel px-3 py-1 rounded-xl text-[11px] font-extrabold text-amber-300 flex items-center gap-1.5 border border-amber-400/50 shadow';
                }
            }
        }

        function appendLog(msg) {
            const box = document.getElementById('activityLogBox');
            const row = document.createElement('div');
            row.innerHTML = msg;
            box.prepend(row);
            while (box.children.length > 8) {
                box.lastChild.remove();
            }
        }

        /* ================= 6. MEKANIK KUIS & INTERAKSI SOAL ================= */
        let quizActiveTimer = null;
        let quizKeyHandler = null;

        function showQuizModal(questionObj, categoryTitle = '🪜 SOAL TANGGA') {
            return new Promise((resolve) => {
                const modal = document.getElementById('quizModal');
                const catBadge = document.getElementById('quizBadgeCategory');
                const numberTag = document.getElementById('quizNumberTag');
                const qTextEl = document.getElementById('quizQuestionText');
                const optsGrid = document.getElementById('quizOptionsGrid');
                const feedbackBox = document.getElementById('quizFeedbackBox');
                const nextBtn = document.getElementById('quizNextBtn');
                const timerBar = document.getElementById('quizTimerBar');
                const timerText = document.getElementById('quizTimerText');

                catBadge.textContent = categoryTitle;
                numberTag.textContent = `Soal #${questionObj.id + 1} dari ${TOTAL_QUESTIONS}`;
                qTextEl.textContent = questionObj.q;

                feedbackBox.classList.add('hidden');
                nextBtn.classList.add('hidden');
                optsGrid.innerHTML = '';

                let isAnswered = false;
                const QUIZ_SECS = 20;
                let timeLeft = QUIZ_SECS;

                timerBar.style.width = '100%';
                timerText.textContent = `${timeLeft}s`;

                clearInterval(quizActiveTimer);
                const startTime = performance.now();
                quizActiveTimer = setInterval(() => {
                    const elapsed = (performance.now() - startTime) / 1000;
                    timeLeft = Math.max(0, QUIZ_SECS - elapsed);
                    timerBar.style.width = `${(timeLeft / QUIZ_SECS) * 100}%`;
                    timerText.textContent = `${Math.ceil(timeLeft)}s`;

                    if (timeLeft <= 0 && !isAnswered) {
                        finishAnswer(-1);
                    }
                }, 100);

                const optionBtns = questionObj.options.map((opt, idx) => {
                    const btn = document.createElement('button');
                    btn.className = 'w-full text-left p-3 rounded-2xl bg-slate-900 border-2 border-slate-700 hover:border-emerald-400 text-white font-bold text-xs transition transform active:scale-98 flex items-center justify-between cursor-pointer';
                    const optLabel = escapeHtml(typeof opt === 'string' ? opt : (opt?.teks || opt?.text || String(opt || '')));
                    btn.innerHTML = `<span>${optLabel}</span><span class="text-[10px] text-slate-400 font-mono">[${idx + 1}]</span>`;
                    btn.onclick = () => finishAnswer(idx);
                    optsGrid.appendChild(btn);
                    return btn;
                });

                modal.classList.remove('hidden');
                modal.classList.add('flex');

                function finishAnswer(chosenIdx) {
                    if (isAnswered) return;
                    isAnswered = true;
                    clearInterval(quizActiveTimer);

                    const isCorrect = (chosenIdx === questionObj.correct);
                    questionObj.answered = true;
                    questionObj.isCorrect = isCorrect;
                    questionObj.selectedOption = chosenIdx >= 0 ? questionObj.options[chosenIdx] : 'Waktu Habis';

                    state.player.answersRecord.push({
                        question: questionObj.q,
                        selectedOption: questionObj.selectedOption,
                        correctKey: questionObj.options[questionObj.correct] || '',
                        isCorrect: isCorrect,
                        explanation: questionObj.explanation || ''
                    });

                    // Kirim progres task ke server backend
                    if (ROOM_CODE !== 'DEMO99') {
                        fetch(`/game/${encodeURIComponent(ROOM_CODE)}/submit-task`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            body: JSON.stringify({
                                task_id: `q_${questionObj.id}`,
                                option_index: chosenIdx,
                                is_correct: isCorrect,
                                score: state.player.score,
                                tasks_completed: state.player.answersRecord.length
                            })
                        }).catch(() => {});
                    }

                    optionBtns.forEach((b, idx) => {
                        b.disabled = true;
                        b.classList.remove('hover:border-emerald-400', 'cursor-pointer');
                        if (idx === chosenIdx) {
                            if (isCorrect) {
                                b.className = 'w-full text-left p-3 rounded-2xl bg-emerald-600/40 border-2 border-emerald-400 text-white font-bold text-xs flex items-center justify-between';
                                b.innerHTML += '<span class="text-emerald-300 font-extrabold">✓ TERSIMPAN</span>';
                            } else {
                                b.className = 'w-full text-left p-3 rounded-2xl bg-sky-600/40 border-2 border-sky-400 text-white font-bold text-xs flex items-center justify-between';
                                b.innerHTML += '<span class="text-sky-300 font-extrabold">✓ TERSIMPAN</span>';
                            }
                        } else {
                            b.className = 'w-full text-left p-3 rounded-2xl bg-slate-900/90 border-2 border-slate-700/80 text-slate-300 font-bold text-xs flex items-center justify-between opacity-75';
                        }
                    });

                    feedbackBox.classList.remove('hidden');
                    if (isCorrect) {
                        SoundFX.correct();
                        state.player.score += 100;
                        state.player.right++;
                        feedbackBox.className = 'py-2 px-3.5 rounded-2xl text-xs font-extrabold text-center mb-3 bg-emerald-500/20 border border-emerald-400 text-emerald-200';
                        feedbackBox.textContent = '🎉 Jawaban Tersimpan! (+100 Poin). Kunci & pembahasan lengkap dapat dilihat di akhir permainan.';
                    } else {
                        SoundFX.wrong();
                        state.player.wrong++;
                        feedbackBox.className = 'py-2 px-3.5 rounded-2xl text-xs font-extrabold text-center mb-3 bg-sky-500/20 border border-sky-400 text-sky-200';
                        feedbackBox.textContent = chosenIdx < 0 ? '⏰ Waktu Habis! Kunci & pembahasan lengkap dapat dilihat di akhir permainan.' : '✓ Jawaban Tersimpan (+0 Poin). Kunci & pembahasan lengkap dapat dilihat di akhir permainan.';
                    }

                    nextBtn.classList.remove('hidden');
                    nextBtn.focus();
                    nextBtn.onclick = () => {
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                        updateUI();
                        resolve(isCorrect);
                    };
                }

                quizKeyHandler = (e) => {
                    if (['1', '2', '3', '4'].includes(e.key) && !isAnswered) {
                        const optIdx = parseInt(e.key) - 1;
                        if (optionBtns[optIdx]) finishAnswer(optIdx);
                    }
                };
            });
        }

        /* ================= 7. GILIRAN & GERAKAN DADU ================= */
        async function takePlayerTurn() {
            if (state.busy || state.gameOver) return;
            state.busy = true;
            updateUI();

            const diceRoll = await rollDiceAnimation();
            state.stepCount++;
            appendLog(`🎲 <strong>${state.player.name}</strong> melempar dadu: <strong>${diceRoll}</strong>`);

            const targetPos = state.player.pos + diceRoll;

            if (targetPos > 100) {
                appendLog(`⚠️ Butuh angka pas untuk sampai 100. Tetap di Kotak ${state.player.pos}.`);
                document.getElementById('statusMessageText').textContent = `Dadu ${diceRoll} melebihi kotak 100. Pion tetap di tempat.`;
            } else {
                for (let i = 0; i < diceRoll; i++) {
                    state.player.pos++;
                    await hopPawnTo(state.player.pos);
                }
                updateUI();

                // Evaluasi Kejadian di Kotak Pendaratan
                const curPos = state.player.pos;

                // 1. TANGGA 🪜 (Wajib Kuis: Benar = Naik, Salah = Tetap di Dasar)
                if (LADDERS[curPos]) {
                    const ladderTop = LADDERS[curPos];
                    state.activeHighlight = ladderTop;
                    appendLog(`🪜 Menemukan Tangga di Kotak ${curPos} menuju ${ladderTop}. Jawab soal untuk naik!`);
                    document.getElementById('statusMessageText').textContent = `Menaiki tangga ke kotak ${ladderTop} jika jawabanmu tepat!`;

                    await new Promise(r => setTimeout(r, 450));
                    const qIdx = LADDER_QUESTION_MAP[curPos] ?? 0;
                    const questionObj = QUESTIONS[qIdx] || QUESTIONS[0];

                    const isRight = await showQuizModal(questionObj, `🪜 SOAL TANGGA #${curPos} ➔ #${ladderTop}`);
                    if (isRight) {
                        appendLog(`✅ Jawaban Benar! Pion memanjat tangga ke Kotak ${ladderTop}.`);
                        state.player.pos = ladderTop;
                        SoundFX.climb();
                        await glidePawnTo(ladderTop, 950);
                    } else {
                        appendLog(`❌ Gagal menjawab soal tangga. Pion tetap di Kotak ${curPos}.`);
                    }
                    state.activeHighlight = 0;
                }
                // 2. KOTAK TASK SOAL ⭐
                else if (TASK_SQUARES[curPos] !== undefined) {
                    const qIdx = TASK_SQUARES[curPos];
                    const questionObj = QUESTIONS[qIdx];

                    if (questionObj && !questionObj.answered) {
                        appendLog(`⭐ Mendarat di Kotak Task #${curPos}! Selesaikan soal kuis.`);
                        document.getElementById('statusMessageText').textContent = `Mengerjakan task soal di kotak ${curPos}...`;

                        await new Promise(r => setTimeout(r, 400));
                        await showQuizModal(questionObj, `⭐ KOTAK TASK SOAL #${curPos}`);
                    }
                }
                // 3. KEPALA ULAR 🐍 (Langsung Turun Tanpa Soal)
                else if (SNAKES[curPos]) {
                    const s = SNAKE_BY_HEAD[curPos];
                    appendLog(`🐍 Kena patukan ular di Kotak ${curPos}! Meluncur turun ke Kotak ${s.tail}.`);
                    document.getElementById('statusMessageText').textContent = `Terkena ular! Meluncur turun ke kotak ${s.tail}.`;

                    await new Promise(r => setTimeout(r, 350));
                    await slideDownSnake(s);
                    state.player.pos = s.tail;
                }
            }

            // Pengecekan Garis Finish Kotak 100
            if (state.player.pos === 100) {
                await handleFinishGate();
                return;
            }

            state.busy = false;
            updateUI();
        }

        /* ================= 8. UJIAN GERBANG FINISH (KOTAK 100) ================= */
        async function handleFinishGate() {
            state.busy = true;
            updateUI();

            const unansweredQuestions = QUESTIONS.filter(q => !q.answered);

            if (unansweredQuestions.length > 0) {
                // Munculkan dialog bahwa ada soal yang terlewati
                appendLog(`🏁 Mencapai Kotak 100! Menyelesaikan ${unansweredQuestions.length} soal yang terlewati.`);
                document.getElementById('statusMessageText').textContent = `Gerbang Finish terkunci! Ada ${unansweredQuestions.length} soal yang terlewati.`;

                const gateModal = document.getElementById('finishGateModal');
                document.getElementById('unansweredCountBadge').textContent = `${unansweredQuestions.length} Soal Terlewati`;
                gateModal.classList.remove('hidden');
                gateModal.classList.add('flex');

                await new Promise((resolve) => {
                    document.getElementById('startFinishGateQuizBtn').onclick = () => {
                        gateModal.classList.add('hidden');
                        gateModal.classList.remove('flex');
                        resolve();
                    };
                });

                // Tampilkan soal yang terlewati satu per satu
                for (let i = 0; i < unansweredQuestions.length; i++) {
                    const qObj = unansweredQuestions[i];
                    await showQuizModal(qObj, `🏁 SOAL TERLEWATI #${i + 1} / ${unansweredQuestions.length}`);
                }
            }

            // Seluruh soal selesai terjawab, nyatakan pemenang & evaluasi
            state.gameOver = true;
            state.busy = false;
            updateUI();
            triggerVictoryCelebration();
        }

        function triggerVictoryCelebration() {
            SoundFX.win();
            appendLog(`🏆 <strong>SELAMAT!</strong> Kamu berhasil menyelesaikan seluruh soal dan menembus Garis Finish!`);
            document.getElementById('statusMessageText').textContent = `🎉 Permainan Selesai! Seluruh soal kuis telah berhasil diselesaikan.`;

            // Canvas Confetti
            try {
                if (typeof confetti === 'function') {
                    confetti({ particleCount: 120, spread: 80, origin: { y: 0.6 } });
                    setTimeout(() => confetti({ particleCount: 90, spread: 100, origin: { y: 0.5 } }), 400);
                }
            } catch (e) {}

            // Tampilkan Modal Evaluasi Belajar Siswa
            if (!IS_HOST && typeof window.showStudentEvaluationModal === 'function') {
                setTimeout(() => {
                    window.showStudentEvaluationModal({
                        studentName: state.player.name,
                        score: state.player.score,
                        totalQuestions: TOTAL_QUESTIONS,
                        correctCount: state.player.right,
                        rank: 1,
                        totalStudents: 1,
                        answers: state.player.answersRecord
                    });
                }, 1200);
            }
        }

        /* ================= 9. EVENT LISTENERS & INISIALISASI ================= */
        document.getElementById('rollDiceBtn').addEventListener('click', takePlayerTurn);

        document.getElementById('toggleSoundBtn').addEventListener('click', () => {
            SoundFX.soundOn = !SoundFX.soundOn;
            document.getElementById('soundIcon').textContent = SoundFX.soundOn ? '🔊' : '🔇';
        });

        document.getElementById('openRulesBtn').addEventListener('click', () => {
            document.getElementById('rulesModal').classList.remove('hidden');
            document.getElementById('rulesModal').classList.add('flex');
        });

        const closeRulesFn = () => {
            document.getElementById('rulesModal').classList.add('hidden');
            document.getElementById('rulesModal').classList.remove('flex');
        };
        document.getElementById('closeRulesBtn').addEventListener('click', closeRulesFn);
        document.getElementById('okRulesBtn').addEventListener('click', closeRulesFn);

        window.addEventListener('keydown', (e) => {
            if (quizKeyHandler) {
                quizKeyHandler(e);
            }
            if ((e.code === 'Space' || e.key === 'Enter') && !document.getElementById('rollDiceBtn').disabled) {
                const quizModal = document.getElementById('quizModal');
                const rulesModal = document.getElementById('rulesModal');
                const finishGateModal = document.getElementById('finishGateModal');

                if (quizModal.classList.contains('hidden') && rulesModal.classList.contains('hidden') && finishGateModal.classList.contains('hidden')) {
                    e.preventDefault();
                    takePlayerTurn();
                }
            }
        });

        async function initGame() {
            await loadAllAssets();
            buildBoardLayer();

            const p0 = pawnCoords(1);
            state.player.x = p0.x;
            state.player.y = p0.y;

            drawDice(1);
            updateUI();
            requestAnimationFrame(renderScene);

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        if (document.readyState === 'loading') {
            window.addEventListener('load', initGame);
        } else {
            initGame();
        }
    </script>
</body>
</html>
