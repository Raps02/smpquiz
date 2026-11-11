@php
    $roomCode = $room->code ?? $room->room_code ?? request('room', 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Battle Kuis Tarik Tambang';
    $teamCount = (int) ($room->team_count ?? request('teams', 2));
    $currentUser = auth()->user();
    $pName = $playerName ?? ($currentUser->name ?? (session('student_name') ?? 'Pemain'));
    // Tim & nama di sesi asli dikunci ke data server; ?team= hanya untuk demo DEMO99.
    $serverTeamId = $player->team ?? session('player_team') ?? 1;
    $playerTeamId = (int) ($roomCode === 'DEMO99' ? request('team', $serverTeamId) : $serverTeamId);
    $initialTeam = ($playerTeamId % 2 === 1) ? 'red' : 'blue';
    // Status host ditentukan controller (pemilik sesi / admin). Parameter URL `?host=1` tidak lagi dipercaya.
    $isHostUser = ! empty($isHost);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>window.qmEsc = window.qmEsc || function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"}[c]; }); };</script>
    <title>🪢 Battle Kuis Tarik Tambang - {{ $roomTitle }} (Tug of War) - PIN: {{ $roomCode }} | QuizMaster SMP</title>
    @include('partials.prevent-back-cache')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @include('partials.broadcasting-config')
    @vite(['resources/js/app.js'])

    <style>
        :root {
            --red-team: #ef4444;
            --red-glow: rgba(239, 68, 68, 0.45);
            --blue-team: #3b82f6;
            --blue-glow: rgba(59, 130, 246, 0.45);
            --gold: #f59e0b;
            --dark-bg: #0f172a;
            --glass-bg: rgba(15, 23, 42, 0.82);
            --glass-border: rgba(255, 255, 255, 0.16);
        }

        * {
            box-sizing: border-box;
            user-select: none;
            -webkit-user-select: none;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background-color: var(--dark-bg);
            font-family: 'Plus Jakarta Sans', sans-serif;
            touch-action: none;
            color: #f8fafc;
        }

        h1, h2, h3, .font-game {
            font-family: 'Fredoka', sans-serif;
            letter-spacing: 0.5px;
        }

        #gameCanvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            display: block;
        }

        .glass-panel {
            background: var(--glass-bg);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid var(--glass-border);
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
        }

        .hud-top {
            position: absolute;
            top: {{ !empty($isHost) ? '62px' : '14px' }};
            left: 50%;
            transform: translateX(-50%);
            z-index: 10;
            width: 96%;
            max-width: 1080px;
            padding: 8px 16px;
            pointer-events: auto;
        }

        @media (max-width: 1366px) {
            .hud-top {
                top: 58px;
            }
        }

        .tug-meter-container {
            position: relative;
            height: 22px;
            background: linear-gradient(90deg, rgba(239,68,68,0.25) 0%, rgba(30,41,59,0.9) 50%, rgba(59,130,246,0.25) 100%);
            border-radius: 999px;
            border: 2px solid rgba(255, 255, 255, 0.25);
            overflow: hidden;
            box-shadow: inset 0 3px 6px rgba(0,0,0,0.6);
        }

        .tug-meter-fill-red {
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            background: linear-gradient(90deg, #b91c1c, #ef4444);
            transition: width 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .tug-meter-fill-blue {
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
            transition: width 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .tug-center-pin {
            position: absolute;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 18px;
            height: 32px;
            background: #facc15;
            border: 2px solid #ffffff;
            border-radius: 6px;
            box-shadow: 0 0 12px rgba(250, 204, 21, 0.9);
            z-index: 5;
            transition: left 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .win-zone-marker {
            position: absolute;
            top: 0;
            bottom: 0;
            width: 3px;
            background: #ffffff;
            opacity: 0.6;
            z-index: 4;
        }

        .quiz-card {
            position: absolute;
            bottom: 12px;
            left: 50%;
            transform: translateX(-50%);
            width: 96%;
            max-width: 780px;
            z-index: 10;
            padding: 14px 18px;
            pointer-events: auto;
            transition: all 0.3s ease;
        }

        .option-btn {
            background: rgba(30, 41, 59, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #f1f5f9;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 9px 14px;
            border-radius: 12px;
            transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
            text-align: left;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .option-btn:hover {
            background: rgba(51, 65, 85, 0.95);
            border-color: rgba(255, 255, 255, 0.4);
            transform: translateY(-2px);
        }

        .option-btn:active {
            transform: scale(0.98);
        }

        .option-btn.correct {
            background: linear-gradient(135deg, #15803d, #22c55e) !important;
            border-color: #86efac !important;
            color: #ffffff !important;
            box-shadow: 0 0 16px rgba(34, 197, 94, 0.6);
        }

        .option-btn.wrong {
            background: linear-gradient(135deg, #991b1b, #ef4444) !important;
            border-color: #fca5a5 !important;
            color: #ffffff !important;
            box-shadow: 0 0 16px rgba(239, 68, 68, 0.6);
        }

        .key-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            font-weight: 800;
            font-size: 0.8rem;
        }


        .action-tray {
            position: absolute;
            bottom: 24px;
            right: 20px;
            z-index: 15;
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: auto;
        }

        .action-round-btn {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.3);
            background: rgba(15, 23, 42, 0.85);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            box-shadow: 0 6px 18px rgba(0,0,0,0.4);
            cursor: pointer;
            transition: transform 0.15s ease, background 0.2s ease;
        }

        .action-round-btn:active {
            transform: scale(0.9);
        }

        .action-round-btn.burst {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            border-color: #fde68a;
            box-shadow: 0 0 16px rgba(245, 158, 11, 0.5);
        }

        .custom-modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(2, 6, 23, 0.82);
            backdrop-filter: blur(10px);
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .modal-card {
            width: 100%;
            max-width: 680px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 24px;
            border-radius: 20px;
        }

        .exit-link-btn {
            text-decoration: none;
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #cbd5e1;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .exit-link-btn:hover {
            background: rgba(239, 68, 68, 0.3);
            border-color: rgba(239, 68, 68, 0.5);
            color: #ffffff;
        }

        @media (max-width: 768px) {
            .quiz-card {
                padding: 10px 14px;
                bottom: 8px;
            }
            .action-tray {
                right: 8px;
                bottom: 12px;
                gap: 8px;
            }
            .action-round-btn {
                width: 44px;
                height: 44px;
                font-size: 1.1rem;
            }
        }
    </style>
    {{-- Popup giliran & jeda setelah jawaban salah (lihat public/js/qm-play-aids.js) --}}
    <script src="{{ asset('js/qm-play-aids.js') }}?v={{ @filemtime(public_path('js/qm-play-aids.js')) }}"></script>
</head>
<body class="bg-slate-950 text-slate-100" style="background-color: #0b1220; color: #f8fafc;">

    <!-- TOP HUD BAR -->
    <div class="hud-top glass-panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-1 gap-2">
            <!-- Sisi Kiri: Tombol Keluar (Khusus Host) & Tim Merah -->
            <div class="d-flex align-items-center gap-2">
                @if(!empty($isHost))
                <a href="{{ Auth::check() ? route('games.index') : url('/') }}" id="btnExitGame" class="exit-link-btn" title="{{ Auth::check() ? 'Kembali ke Katalog Game' : 'Keluar ke Beranda' }}" onclick="return confirm('Apakah Anda yakin ingin keluar dari arena Tarik Tambang?');">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>{{ Auth::check() ? 'Katalog Game' : 'Keluar' }}</span>
                </a>
                @endif

                <span class="badge bg-danger px-3 py-2 rounded-pill font-game fs-6 shadow-sm">
                    <i class="fa-solid fa-fire me-1"></i> TIM MERAH: <span id="redScoreDisplay">0</span>
                </span>
                <span class="badge bg-secondary bg-opacity-50 text-light d-none d-md-inline" id="redMembersCount">
                    1 Pemain
                </span>
            </div>

            <!-- Sisi Tengah: Info Room, Reverb Badge, Modal Tim & Konfigurasi -->
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-dark border border-secondary text-light px-2 py-1 rounded-pill font-monospace" style="font-size:0.75rem;">
                    PIN: {{ $roomCode }}
                </span>
                <span id="connectionBadge" class="badge bg-info text-dark px-2 py-1 rounded-pill" style="font-size:0.75rem;">
                    <i class="fa-solid fa-spinner fa-spin me-1"></i>Menghubungkan...
                </span>
                {{-- Pilih tim & konfigurasi hanya untuk guru; murid memakai tim dari pembagian kelompok. --}}
                @if(!empty($isHost))
                <button class="btn btn-sm btn-outline-light rounded-pill px-3" id="btnOpenTeamPicker" onclick="openLobbyModal()">
                    <i class="fa-solid fa-users me-1"></i>Pilih Tim
                </button>
                <button class="btn btn-sm btn-warning text-dark fw-bold rounded-pill px-3" id="btnOpenGameConfig" onclick="openConfigModal()">
                    <i class="fa-solid fa-sliders me-1"></i>Konfig
                </button>
                @endif
            </div>

            <!-- Sisi Kanan: Tim Biru -->
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-secondary bg-opacity-50 text-light d-none d-md-inline" id="blueMembersCount">
                    1 Pemain
                </span>
                <span class="badge bg-primary px-3 py-2 rounded-pill font-game fs-6 shadow-sm">
                    TIM BIRU: <span id="blueScoreDisplay">0</span> <i class="fa-solid fa-water ms-1"></i>
                </span>
            </div>
        </div>

        <!-- Tug Meter Progress Bar -->
        <div class="tug-meter-container">
            <div class="win-zone-marker" style="left: 15%;" title="Garis Menang Tim Merah (-100)"></div>
            <div class="win-zone-marker" style="left: 85%;" title="Garis Menang Tim Biru (+100)"></div>
            <div id="meterRed" class="tug-meter-fill-red" style="width: 50%;"></div>
            <div id="meterBlue" class="tug-meter-fill-blue" style="width: 50%;"></div>
            <div id="meterPin" class="tug-center-pin" style="left: 50%;"></div>
        </div>
        <div class="d-flex justify-content-between mt-1" style="font-size: 0.72rem; color: #94a3b8;">
            <span><i class="fa-solid fa-flag-checkered text-danger me-1"></i>Batas Menang Merah (-100)</span>
            <span id="ropePosText" class="fw-bold text-warning">Posisi Pita: 0 (Seimbang)</span>
            <span>Batas Menang Biru (+100) <i class="fa-solid fa-flag-checkered text-primary ms-1"></i></span>
        </div>
    </div>

    <!-- FULLSCREEN CANVAS ARENA -->
    <canvas id="gameCanvas"></canvas>

    <!-- FLOATING QUIZ PANEL -->
    <div class="quiz-card glass-panel" id="quizPanel">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1">
                    <i class="fa-solid fa-brain me-1"></i>SOAL #<span id="qNumber">1</span>
                </span>
                <span id="turnStatusBadge" class="badge bg-success text-white fw-bold rounded-pill px-2.5 py-1">
                    <i class="fa-solid fa-bullhorn me-1"></i>🎯 GILIRAN KAMU
                </span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="text-info small fw-bold" id="streakText"><i class="fa-solid fa-fire-flame-curved me-1"></i>Streak: 0x</span>
                <span class="badge bg-dark border border-secondary text-light" id="playerIdentityBadge">
                    Kamu: {{ $initialTeam === 'red' ? 'Tim Merah' : 'Tim Biru' }}
                </span>
            </div>
        </div>

        <div class="mb-3">
            <h5 class="fw-bold text-white mb-1" id="questionText" style="line-height: 1.4; font-size: 0.96rem;">
                Memuat bank soal kuis...
            </h5>
            <small class="text-secondary" id="feedbackStatus">Jawab dengan cepat & tepat untuk menarik tambang ke kubu kelompokmu!</small>
        </div>

        <div class="row g-2" id="optionsContainer">
            <!-- Dynamically populated options -->
        </div>
    </div>


    <!-- ACTION TRAY (BURST PULL & CHEER EMOTES) — disembunyikan untuk guru penonton di sesi asli -->
    <div class="action-tray" @if(! empty($isHost) && ! empty($roomCode) && $roomCode !== 'DEMO99') style="display:none" @endif>
        <button class="action-round-btn burst" id="burstBtn" onclick="triggerBurstPull()" title="Gunakan Tenaga Burst Tarikan!">
            <i class="fa-solid fa-bolt"></i>
        </button>
        <span class="badge bg-dark border border-warning text-warning small text-center" id="staminaLabel" style="font-size:0.65rem;">100%</span>
        <button class="action-round-btn" onclick="sendEmote('💪')" title="Kirim Sorakan Otot!">💪</button>
        <button class="action-round-btn" onclick="sendEmote('🔥')" title="Kirim Semangat Api!">🔥</button>
    </div>

    <!-- LOBBY / TEAM PICKER MODAL -->
    <div class="custom-modal-backdrop d-none" id="lobbyModal">
        <div class="modal-card glass-panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="font-game mb-0"><i class="fa-solid fa-users text-warning me-2"></i>Pilih Tim & Karakter</h3>
                <button class="btn btn-sm btn-outline-light rounded-circle" onclick="closeLobbyModal()"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold">Nama Panggilan Kamu:</label>
                <input type="text" id="inputPlayerName" class="form-control bg-dark text-white border-secondary" value="{{ $pName }}">
            </div>
            <div class="row g-3 mb-4">
                <div class="col-6">
                    <button class="btn btn-outline-danger w-100 py-3 rounded-4 text-center font-game" id="btnSelectRed" onclick="selectTeam('red')">
                        <i class="fa-solid fa-shield-halved fa-2x mb-2 d-block"></i>
                        <span class="fs-5">TIM MERAH</span>
                        <small class="d-block text-secondary">Arah Tarik Kiri (-)</small>
                    </button>
                </div>
                <div class="col-6">
                    <button class="btn btn-outline-primary w-100 py-3 rounded-4 text-center font-game" id="btnSelectBlue" onclick="selectTeam('blue')">
                        <i class="fa-solid fa-shield-halved fa-2x mb-2 d-block"></i>
                        <span class="fs-5">TIM BIRU</span>
                        <small class="d-block text-secondary">Arah Tarik Kanan (+)</small>
                    </button>
                </div>
            </div>
            <div class="text-end">
                <button class="btn btn-success fw-bold px-4 rounded-pill" onclick="saveLobbySelection()">
                    <i class="fa-solid fa-check me-1"></i>Terapkan & Kembali ke Arena
                </button>
            </div>
        </div>
    </div>

    <!-- CONFIGURATION MODAL -->
    <div class="custom-modal-backdrop d-none" id="configModal">
        <div class="modal-card glass-panel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="font-game mb-0"><i class="fa-solid fa-sliders text-warning me-2"></i>Konfigurasi Tarik Tambang</h3>
                <button class="btn btn-sm btn-outline-light rounded-circle" onclick="closeConfigModal()"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <ul class="nav nav-pills gap-2 mb-3" id="configTabs">
                <li class="nav-item">
                    <button class="nav-link active rounded-pill py-1 px-3 small fw-bold" onclick="switchConfigTab('tabBackend', this)">
                        1. Laravel & Reverb
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link rounded-pill py-1 px-3 small fw-bold" onclick="switchConfigTab('tabGameplay', this)">
                        2. Fisika & Bot
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link rounded-pill py-1 px-3 small fw-bold" onclick="switchConfigTab('tabQuestions', this)">
                        3. Bank Soal JSON
                    </button>
                </li>
            </ul>

            <!-- Tab 1: Reverb Settings -->
            <div id="tabBackend" class="config-tab-pane">
                <div class="p-3 rounded-3 mb-3" style="background: rgba(15,23,42,0.65); border: 1px solid rgba(56,189,248,0.3);">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="cfgEnableBackend" checked>
                        <label class="form-check-label fw-bold text-warning" for="cfgEnableBackend">
                            Aktifkan Sinkronisasi Real-time Laravel Reverb
                        </label>
                    </div>
                    <small class="text-secondary d-block">
                        Secara otomatis menghubungkan seluruh siswa dalam room <b>{{ $roomCode }}</b> melalui Laravel Reverb WebSocket.
                    </small>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Laravel API Endpoint (Callback Tarikan)</label>
                        <input type="text" id="cfgApiUrl" class="form-control form-control-sm bg-dark text-white border-secondary" value="{{ route('game.kelompok.hasil') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Nama Channel Broadcast</label>
                        <input type="text" id="cfgChannelName" class="form-control form-control-sm bg-dark text-white border-secondary" value="tug-of-war.{{ $roomCode }}">
                    </div>
                </div>
            </div>

            <!-- Tab 2: Gameplay Settings -->
            <div id="tabGameplay" class="config-tab-pane d-none">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Kekuatan Tarikan per Jawaban Benar</label>
                        <input type="number" id="cfgPullPower" class="form-control bg-dark text-white border-secondary" value="14" min="2" max="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Penalti Jawaban Salah (Dorongan Lawan)</label>
                        <input type="number" id="cfgPenaltyPower" class="form-control bg-dark text-white border-secondary" value="6" min="0" max="30">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Jumlah Visual Chibi per Kelompok</label>
                        <input type="number" id="cfgTeamSize" class="form-control bg-dark text-white border-secondary" value="4" min="1" max="8">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Tema Latar Arena</label>
                        <select id="cfgArenaTheme" class="form-select bg-dark text-white border-secondary">
                            <option value="kemerdekaan" selected>🇮🇩 Lomba 17 Agustus Lapangan Sekolah</option>
                            <option value="sekolah">🏫 Halaman Upacara Sekolah</option>
                            <option value="stadion">🏟️ Stadion Malam Lampu Sorot</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-bold">Simulasi Bot AI (Bila Sendiri / Demo)</label>
                        <select id="cfgBotDifficulty" class="form-select bg-dark text-white border-secondary">
                            <option value="off">Matikan Bot (Pemain Nyata Saja)</option>
                            <option value="easy">Santai (Bot menarik tiap 3.5s)</option>
                            <option value="normal" selected>Kompetitif (Bot menarik tiap 2.2s)</option>
                            <option value="hard">Sengit (Bot menarik tiap 1.2s)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Questions JSON -->
            <div id="tabQuestions" class="config-tab-pane d-none">
                <label class="form-label small fw-bold">Daftar Soal Kuis (Format JSON Array)</label>
                <textarea id="cfgQuestionsJson" class="form-control font-monospace bg-dark text-white border-secondary" rows="8" style="font-size: 0.8rem;"></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top border-secondary">
                <button class="btn btn-outline-light rounded-pill px-4" onclick="resetMatchState()">
                    <i class="fa-solid fa-rotate-left me-1"></i>Reset Posisi Tali
                </button>
                <button class="btn btn-success fw-bold rounded-pill px-4" onclick="saveCustomConfig()">
                    <i class="fa-solid fa-floppy-disk me-1"></i>Terapkan Konfigurasi
                </button>
            </div>
        </div>
    </div>

    <!-- WINNER MODAL -->
    <div class="custom-modal-backdrop d-none" id="winnerModal">
        <div class="modal-card glass-panel text-center" style="max-width: 550px;">
            <div class="display-1 mb-2" id="winnerTrophy">🏆</div>
            <h2 class="font-game mb-2" id="winnerTitle">TIM MERAH MENANG!</h2>
            <p class="text-light opacity-75 mb-3" id="winnerDesc">
                Kerja sama tim yang luar biasa! Pita tambang berhasil ditarik melewati garis batas kemenangan.
            </p>

            <!-- Tinjau Pembahasan & Kunci Jawaban Lengkap (Di Akhir Game) -->
            <div id="tarikTambangReviewWrap" class="w-full text-start mb-3 pt-3 border-top border-secondary">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-warning text-uppercase">
                        <i class="fa-solid fa-book-open me-1"></i>Pembahasan & Kunci Jawaban
                    </span>
                    <span class="badge bg-secondary text-white" id="tarikTambangReviewCount">0 Soal</span>
                </div>
                <div id="tarikTambangReviewList" class="overflow-auto pr-1" style="max-height: 200px; font-size: 0.8rem;"></div>
            </div>

            <div class="d-flex justify-content-center gap-3">
                <a href="{{ !empty($isHost) ? (Auth::check() ? route('games.index') : url('/')) : url('/') }}" class="btn btn-outline-light rounded-pill px-4">
                    <i class="fa-solid fa-arrow-left me-1"></i>{{ !empty($isHost) ? 'Keluar' : 'Selesai & Ke Beranda' }}
                </a>
                <button class="btn btn-warning fw-bold text-dark rounded-pill px-5 font-game" onclick="resetMatchState()">
                    <i class="fa-solid fa-rotate-right me-1"></i>MAIN LAGI
                </button>
            </div>
        </div>
    </div>

    <script>
        const RAW_QUESTIONS = @json($questions ?? []);
        const IS_HOST_VIEW = @json((bool) ($isHost ?? false));
        const DEFAULT_QUESTIONS = [
            {
                q: "Hasil dari (-12) + 7 × (-3) adalah...",
                options: ["-33", "-9", "9", "33"],
                answer: 0
            },
            {
                q: "Organ tubuh manusia yang berfungsi memompa darah ke seluruh tubuh adalah...",
                options: ["Paru-paru", "Jantung", "Hati", "Ginjal"],
                answer: 1
            },
            {
                q: "Planet terbesar di dalam sistem tata surya kita adalah...",
                options: ["Bumi", "Saturnus", "Jupiter", "Mars"],
                answer: 2
            },
            {
                q: "Sila ke-3 Pancasila yang dilambangkan dengan pohon beringin berbunyi...",
                options: ["Ketuhanan Yang Maha Esa", "Persatuan Indonesia", "Kemanusiaan yang adil dan beradab", "Keadilan sosial bagi seluruh rakyat Indonesia"],
                answer: 1
            },
            {
                q: "Organel sel yang berfungsi sebagai tempat penghasil energi (respirasi sel) adalah...",
                options: ["Ribosom", "Mitokondria", "Lisosom", "Badan Golgi"],
                answer: 1
            }
        ];

        function parseQuestions(rawList) {
            if (!Array.isArray(rawList) || rawList.length === 0) return DEFAULT_QUESTIONS;
            return rawList.map(q => {
                let qText = q.pertanyaan || q.q || q.question || 'Pertanyaan Kuis';
                let opts = [];
                let correctIdx = 0;

                if (Array.isArray(q.pilihan)) {
                    opts = q.pilihan.map((p, idx) => {
                        if (p.benar) correctIdx = idx;
                        return p.teks || p;
                    });
                    if (typeof q.jawaban === 'number') correctIdx = q.jawaban;
                } else if (Array.isArray(q.options)) {
                    if (typeof q.options[0] === 'string') {
                        opts = q.options;
                        correctIdx = typeof q.answer === 'number' ? q.answer : 0;
                    } else {
                        opts = q.options.map((p, idx) => {
                            if (p.benar) correctIdx = idx;
                            return p.teks || p;
                        });
                    }
                }
                return {
                    q: qText,
                    options: opts.length >= 2 ? opts : ["Pilihan A", "Pilihan B", "Pilihan C", "Pilihan D"],
                    answer: correctIdx,
                    explanation: q.pembahasan || q.explanation || ''
                };
            });
        }

        const GAME_CONFIG = {
            useLaravelBackend: true,
            apiEndpoint: "{{ route('game.kelompok.hasil') }}",
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            reverb: {
                channelPrefix: 'tug-of-war.{{ $roomCode }}',
                eventName: '.RopePulled'
            },
            gameplay: {
                pullPower: 14,
                penaltyPower: 6,
                winThreshold: 100,
                teamSize: 4,
                arenaTheme: 'kemerdekaan',
                botDifficulty: '{{ $roomCode === 'DEMO99' ? 'normal' : 'off' }}'
            },
            questions: parseQuestions(RAW_QUESTIONS)
        };

        const SoundFX = {
            ctx: null,
            init() {
                if (!this.ctx) {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (AudioCtx) this.ctx = new AudioCtx();
                }
            },
            playTone(freq, type = 'sine', duration = 0.15, vol = 0.15) {
                try {
                    this.init();
                    if (!this.ctx) return;
                    const osc = this.ctx.createOscillator();
                    const gain = this.ctx.createGain();
                    osc.type = type;
                    osc.frequency.setValueAtTime(freq, this.ctx.currentTime);
                    gain.gain.setValueAtTime(vol, this.ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + duration);
                    osc.connect(gain);
                    gain.connect(this.ctx.destination);
                    osc.start();
                    osc.stop(this.ctx.currentTime + duration);
                } catch (e) {}
            },
            correct() {
                this.playTone(523.25, 'triangle', 0.12, 0.2);
                setTimeout(() => this.playTone(659.25, 'triangle', 0.18, 0.2), 90);
            },
            wrong() {
                this.playTone(190, 'sawtooth', 0.22, 0.18);
            },
            pull() {
                this.playTone(140, 'square', 0.1, 0.12);
            },
            win() {
                [523, 659, 783, 1046].forEach((f, idx) => {
                    setTimeout(() => this.playTone(f, 'triangle', 0.22, 0.22), idx * 110);
                });
            }
        };

        // Mode penonton: guru di sesi asli hanya memantau (tidak menjawab, menarik, atau bersorak).
        const IS_SPECTATOR = {{ (! empty($isHost) && ! empty($roomCode) && $roomCode !== 'DEMO99') ? 'true' : 'false' }};
        // Sesi asli: tim & nama murid mengikuti data server. Giliran estafet dicocokkan berdasarkan nama,
        // sehingga mengganti nama/tim di klien bisa dipakai untuk menjawab atas nama teman.
        const IDENTITY_LOCKED = {{ ($roomCode !== 'DEMO99') ? 'true' : 'false' }};
        const ARENA_SUFFIX = "{{ $arenaChannelSuffix ?? '' }}";

        const state = {
            playerName: @json($pName),
            roomId: @json($roomCode),
            myTeam: @json($initialTeam),
            ropePos: 0,
            targetRopePos: 0,
            redScore: 0,
            blueScore: 0,
            streak: 0,
            stamina: 100,
            currentQuestionIdx: 0,
            // Tim yang sudah menjawab semua soal (soal tidak lagi diulang tanpa akhir).
            teamsDone: { red: false, blue: false },
            selectedOption: null,
            answersHistory: [],
            isGameOver: false,
            animTick: 0,
            pullFlashTimer: 0,
            playerOffset: { x: 0, y: 0 },
            onlineRedMembers: [],
            onlineBlueMembers: [],
            isMyTurn: true,
            characters: [],
            particles: [],
            floatingTexts: [],
            echoChannel: null,
            botTimer: null
        };

        function initCharacters() {
            const count = GAME_CONFIG.gameplay.teamSize;
            const sampleRed = ['Raka', 'Bima', 'Sinta', 'Dito', 'Aldo', 'Nisa', 'Tegar', 'Putri'];
            const sampleBlue = ['Kevin', 'Maya', 'Reza', 'Laras', 'Fajar', 'Vina', 'Bayu', 'Citra'];
            // Sesi asli: tampilkan anggota yang online (pemain sendiri di depan); pratinjau: nama contoh.
            const roster = (online, sample, team) => {
                if (!online || !online.length) return sample;
                const list = online.slice(0, 8);
                if (state.myTeam === team && !IS_SPECTATOR) {
                    const rest = list.filter((n) => n !== state.playerName);
                    return [state.playerName, ...rest].slice(0, 8);
                }
                return list;
            };
            const redNames = roster(state.onlineRedMembers, sampleRed, 'red');
            const blueNames = roster(state.onlineBlueMembers, sampleBlue, 'blue');
            const hasOnline = state.onlineRedMembers.length + state.onlineBlueMembers.length > 0;
            const redCount = hasOnline ? Math.max(1, Math.min(8, redNames.length)) : count;
            const blueCount = hasOnline ? Math.max(1, Math.min(8, blueNames.length)) : count;
            const oldChars = new Map(state.characters.map((c) => [c.team + ':' + c.name, c]));
            state.characters = [];
            const addTeam = (team, names, total, color) => {
                for (let i = 0; i < total; i++) {
                    const name = names[i % names.length];
                    const prev = oldChars.get(team + ':' + name);
                    state.characters.push({
                        team,
                        index: i,
                        isLeader: i === 0,
                        name: (!hasOnline && state.myTeam === team && i === 0) ? state.playerName : name,
                        color,
                        emote: prev ? prev.emote : null,
                        emoteTimer: prev ? prev.emoteTimer : 0
                    });
                }
            };
            addTeam('red', redNames, redCount, '#dc2626');
            addTeam('blue', blueNames, blueCount, '#2563eb');

            document.getElementById('redMembersCount').textContent = `${redCount} Pemain`;
            document.getElementById('blueMembersCount').textContent = `${blueCount} Pemain`;
            updatePlayerIdentityBadge();
        }

        function updatePlayerIdentityBadge() {
            const badge = document.getElementById('playerIdentityBadge');
            if (badge && IS_SPECTATOR) {
                badge.className = 'badge bg-warning text-dark';
                badge.textContent = '👁 Guru · Mode Penonton';
                return;
            }
            if (badge) {
                badge.className = state.myTeam === 'red' ? 'badge bg-danger text-white' : 'badge bg-primary text-white';
                badge.textContent = `Kamu: ${state.playerName} (${state.myTeam === 'red' ? 'Tim Merah' : 'Tim Biru'})`;
            }
        }

        function setupReverbWebSocket() {
            const badge = document.getElementById('connectionBadge');

            if (!GAME_CONFIG.useLaravelBackend || !window.Echo) {
                badge.className = 'badge bg-warning text-dark px-2 py-1 rounded-pill';
                badge.innerHTML = '<i class="fa-solid fa-bolt me-1"></i>Mode: Simulasi Lokal';
                startBotSimulation();
                return;
            }

            stopBotSimulation();
            badge.className = 'badge bg-info text-dark px-2 py-1 rounded-pill';
            badge.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Menghubungkan Reverb...';

            try {
                const channelName = 'tug-of-war.' + state.roomId + ARENA_SUFFIX; // channel per Sub-Arena
                const ch = window.Echo.join(channelName);
                state.echoChannel = ch;

                ch.here((members) => {
                    badge.className = 'badge bg-success text-white px-2 py-1 rounded-pill';
                    badge.innerHTML = `<i class="fa-solid fa-plug-circle-check me-1"></i>Reverb Live (${members.length} Online)`;
                    const redList = members.filter(m => (m.team === 1 || m.team === 'red')).map(m => m.name);
                    const blueList = members.filter(m => (m.team === 2 || m.team === 'blue')).map(m => m.name);
                    state.onlineRedMembers = redList;
                    state.onlineBlueMembers = blueList;
                    if (redList.length > 0) document.getElementById('redMembersCount').textContent = `${redList.length} Pemain`;
                    if (blueList.length > 0) document.getElementById('blueMembersCount').textContent = `${blueList.length} Pemain`;
                    initCharacters();
                    renderCurrentQuestion();
                })
                .joining((member) => {
                    if (member.team === 1 || member.team === 'red') {
                        if (!state.onlineRedMembers.includes(member.name)) state.onlineRedMembers.push(member.name);
                    } else {
                        if (!state.onlineBlueMembers.includes(member.name)) state.onlineBlueMembers.push(member.name);
                    }
                    spawnFloatingText(
                        window.innerWidth / 2,
                        window.innerHeight * 0.35,
                        `${member.name} Bergabung!`,
                        (member.team === 1 || member.team === 'red') ? '#f87171' : '#60a5fa'
                    );
                    initCharacters();
                    renderCurrentQuestion();
                })
                .leaving((member) => {
                    state.onlineRedMembers = state.onlineRedMembers.filter(n => n !== member.name);
                    state.onlineBlueMembers = state.onlineBlueMembers.filter(n => n !== member.name);
                    initCharacters();
                    renderCurrentQuestion();
                })
                .listenForWhisper('team-relay-answered', (data) => {
                    if (data.team === state.myTeam && data.qIdx === state.currentQuestionIdx) {
                        handleAnswerResult(data.selectedIndex, data.isCorrect, data.responder);
                    }
                })
                .listenForWhisper('team-done', (data) => {
                    if (data && (data.team === 'red' || data.team === 'blue')) markTeamDone(data.team, false);
                })
                .listenForWhisper('rope-pulled', (data) => {
                    if (typeof data.ropePosition === 'number') {
                        state.targetRopePos = Math.max(-100, Math.min(100, data.ropePosition));
                    }
                    if (typeof data.redScore === 'number') state.redScore = data.redScore;
                    if (typeof data.blueScore === 'number') state.blueScore = data.blueScore;
                    if (data.lastPuller) {
                        spawnFloatingText(
                            window.innerWidth / 2,
                            window.innerHeight * 0.42,
                            `${data.lastPuller} Menarik!`,
                            data.team === 'red' ? '#f87171' : '#60a5fa'
                        );
                    }
                    updateHudNumbers();
                    checkWinCondition();
                })
                .listenForWhisper('player-emote', (data) => {
                    const char = state.characters.find(c => c.name === data.player || (c.team === data.team && c.isLeader));
                    if (char) {
                        char.emote = data.emote;
                        char.emoteTimer = 90;
                    }
                })
                .listen('.GameSessionFinished', () => {
                    alert('Sesi kuis telah ditutup oleh Guru.');
                    window.location.href = "{{ Auth::check() ? route('dashboard') : url('/') }}";
                });
            } catch (err) {
                console.warn('Echo setup error:', err);
                badge.className = 'badge bg-warning text-dark px-2 py-1 rounded-pill';
                badge.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i>Mode Fallback';
                startBotSimulation();
            }
        }

        async function dispatchRopePull(team, power, reasonText = 'TARIK!') {
            if (IS_SPECTATOR || state.isGameOver) return;

            const direction = team === 'red' ? -1 : 1;
            state.targetRopePos = Math.max(-100, Math.min(100, state.targetRopePos + (direction * power)));
            state.pullFlashTimer = 12;

            if (team === 'red') state.redScore += Math.round(power * 10);
            else state.blueScore += Math.round(power * 10);

            SoundFX.pull();
            spawnDustParticles(team);
            spawnFloatingText(
                window.innerWidth / 2 + (direction * 60),
                window.innerHeight * 0.45,
                `${reasonText} (${team === 'red' ? '-' : '+'}${power})`,
                team === 'red' ? '#f87171' : '#60a5fa'
            );

            updateHudNumbers();
            checkWinCondition();

            if (state.echoChannel && typeof state.echoChannel.whisper === 'function') {
                state.echoChannel.whisper('rope-pulled', {
                    ropePosition: state.targetRopePos,
                    redScore: state.redScore,
                    blueScore: state.blueScore,
                    lastPuller: state.playerName,
                    team: team,
                    power: power
                });
            }
        }

        function getMyTeamMembers() {
            const online = (state.myTeam === 'red' ? state.onlineRedMembers : state.onlineBlueMembers);
            if (online && online.length > 0) return online;

            const count = GAME_CONFIG.gameplay.teamSize || 4;
            const defaultNames = state.myTeam === 'red'
                ? ['Raka', 'Bima', 'Sinta', 'Dito', 'Aldo', 'Nisa', 'Tegar', 'Putri']
                : ['Kevin', 'Maya', 'Reza', 'Laras', 'Fajar', 'Vina', 'Bayu', 'Citra'];
            const list = [state.playerName];
            for (let i = 0; i < defaultNames.length; i++) {
                if (list.length >= count) break;
                if (defaultNames[i].toLowerCase() !== state.playerName.toLowerCase()) {
                    list.push(defaultNames[i]);
                }
            }
            return list;
        }

        function getActiveResponder() {
            const members = getMyTeamMembers();
            const turnIdx = state.currentQuestionIdx % members.length;
            return members[turnIdx] || state.playerName;
        }

        function renderCurrentQuestion() {
            if (!GAME_CONFIG.questions.length) return;
            const qObj = GAME_CONFIG.questions[state.currentQuestionIdx % GAME_CONFIG.questions.length];
            document.getElementById('qNumber').textContent = (state.currentQuestionIdx + 1);
            document.getElementById('questionText').textContent = qObj.q;

            const activeResponder = getActiveResponder();
            const isMyTurn = !IS_SPECTATOR && (activeResponder.toLowerCase() === state.playerName.toLowerCase());
            state.isMyTurn = isMyTurn;

            const turnBadge = document.getElementById('turnStatusBadge');
            const feedbackEl = document.getElementById('feedbackStatus');

            if (turnBadge) {
                if (isMyTurn) {
                    turnBadge.className = 'badge bg-success text-white fw-bold rounded-pill px-2.5 py-1 animate-pulse';
                    turnBadge.innerHTML = '<i class="fa-solid fa-bullhorn me-1"></i>🎯 GILIRAN KAMU MENJAWAB';
                } else {
                    turnBadge.className = 'badge bg-secondary text-white fw-bold rounded-pill px-2.5 py-1';
                    turnBadge.innerHTML = `<i class="fa-solid fa-eye me-1"></i>👀 MENONTON: ${qmEsc(activeResponder)}`;
                }
            }

            if (feedbackEl) {
                feedbackEl.className = isMyTurn ? 'text-warning fw-bold' : 'text-info';
                feedbackEl.innerHTML = isMyTurn
                    ? `🎯 Giliranmu, <strong>${qmEsc(state.playerName)}</strong>! Pilih jawaban tepat untuk menarik tambang kelompokmu!`
                    : `👀 Mode Menonton: Giliran <strong>${qmEsc(activeResponder)}</strong> sedang menjawab. Semangati temanmu! 💪🔥`;
            }

            const container = document.getElementById('optionsContainer');
            container.innerHTML = '';
            const keys = ['A', 'B', 'C', 'D'];

            qObj.options.forEach((optText, idx) => {
                const col = document.createElement('div');
                col.className = 'col-12 col-sm-6';
                const btn = document.createElement('button');
                btn.className = `option-btn ${!isMyTurn ? 'opacity-50' : ''}`;
                btn.id = `optBtn_${idx}`;
                btn.disabled = !isMyTurn;
                const keyBadge = document.createElement('span');
                keyBadge.className = 'key-badge';
                keyBadge.textContent = keys[idx];
                const optLabel = document.createElement('span');
                optLabel.className = 'flex-grow-1';
                optLabel.textContent = optText;
                btn.append(keyBadge, optLabel);
                if (isMyTurn) {
                    btn.onclick = () => submitQuizAnswer(idx);
                }
                col.appendChild(btn);
                container.appendChild(col);
            });

            // Popup giliran: "Sekarang waktunya kamu menjawab!" / "Temanmu X sedang berpikir…"
            if (!IS_SPECTATOR && !state.isGameOver && window.QMTurnPopup) {
                window.QMTurnPopup.show(isMyTurn, activeResponder, state.currentQuestionIdx);
            }
            // Jawaban regu sebelumnya salah: penjawab soal ini menunggu 3 detik (baca soal dulu).
            if (state.lockNextQuestion) {
                state.lockNextQuestion = false;
                if (isMyTurn && window.QMWrongLock) window.QMWrongLock.lock(container, 3);
            }
        }

        // Kirim jawaban ke server; diulang otomatis bila koneksi putus sesaat.
        function submitAnswerToServer(questionIndex, answerIndex, attempt = 0) {
            if (IS_HOST_VIEW || state.roomId === 'DEMO99' || !RAW_QUESTIONS.length) return;
            fetch(`/game/${encodeURIComponent(state.roomId)}/submit-task`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': GAME_CONFIG.csrfToken
                },
                body: JSON.stringify({ task_id: `q_${questionIndex}`, option_index: answerIndex, answer_index: answerIndex }) // format API yang berlaku; nilai dihitung server
            }).then(res => {
                if (res.status >= 500 || res.status === 429) throw new Error(`HTTP ${res.status}`);
            }).catch(err => {
                if (attempt < 5) setTimeout(() => submitAnswerToServer(questionIndex, answerIndex, attempt + 1), 1000 * 2 ** attempt);
                else console.warn('Jawaban gagal terkirim:', err);
            });
        }

        function submitQuizAnswer(selectedIndex) {
            if (IS_SPECTATOR || state.isGameOver || !state.isMyTurn) return;
            const qObj = GAME_CONFIG.questions[state.currentQuestionIdx % GAME_CONFIG.questions.length];
            const isCorrect = (selectedIndex === qObj.answer);

            if (state.echoChannel && typeof state.echoChannel.whisper === 'function') {
                state.echoChannel.whisper('team-relay-answered', {
                    team: state.myTeam,
                    qIdx: state.currentQuestionIdx,
                    selectedIndex: selectedIndex,
                    isCorrect: isCorrect,
                    responder: state.playerName
                });
            }

            handleAnswerResult(selectedIndex, isCorrect, state.playerName);
        }

        function handleAnswerResult(selectedIndex, isCorrect, responderName = '') {
            const qObj = GAME_CONFIG.questions[state.currentQuestionIdx % GAME_CONFIG.questions.length];
            submitAnswerToServer(state.currentQuestionIdx % GAME_CONFIG.questions.length, selectedIndex);
            const selectedBtn = document.getElementById(`optBtn_${selectedIndex}`);
            const feedbackEl = document.getElementById('feedbackStatus');

            // Simpan riwayat jawaban untuk review di akhir game
            state.answersHistory.push({
                num: state.answersHistory.length + 1,
                question: qObj.q,
                selectedOption: selectedIndex >= 0 ? (qObj.options[selectedIndex] ?? `Pilihan ${selectedIndex + 1}`) : 'Waktu Habis',
                correctKey: qObj.options[qObj.answer] ?? '-',
                isCorrect: isCorrect,
                explanation: qObj.explanation || 'Pembahasan materi tarik tambang.'
            });

            const who = responderName ? `${responderName}: ` : '';

            if (isCorrect) {
                if (selectedBtn) selectedBtn.classList.add('correct');
                state.streak++;
                const bonus = Math.min(10, (state.streak - 1) * 2);
                const totalPower = Number(GAME_CONFIG.gameplay.pullPower) + bonus;

                SoundFX.correct();
                if (feedbackEl) {
                    feedbackEl.className = 'fw-bold text-success';
                    feedbackEl.textContent = `✓ TERSIMPAN! ${who}Tarikan Kuat +${totalPower} Power! (Kunci lengkap di akhir)`;
                }
                dispatchRopePull(state.myTeam, totalPower, `JAWAB BENAR! 🔥`);
            } else {
                if (selectedBtn) selectedBtn.classList.add('wrong');
                // TIDAK MENAMPILKAN KUNCI JAWABAN SAAT INI (Kunci akan ditampilkan di akhir game)
                state.streak = 0;

                state.lockNextQuestion = true;
                const enemyTeam = state.myTeam === 'red' ? 'blue' : 'red';
                const penalty = Number(GAME_CONFIG.gameplay.penaltyPower);
                SoundFX.wrong();
                if (feedbackEl) {
                    feedbackEl.className = 'fw-bold text-warning';
                    feedbackEl.textContent = `✓ TERSIMPAN (+0 poin)! ${who}Simak kunci jawaban di akhir pertandingan.`;
                }
                if (penalty > 0) {
                    dispatchRopePull(enemyTeam, penalty, `PENALTI LAWAN!`);
                }
            }

            document.getElementById('streakText').innerHTML = `<i class="fa-solid fa-fire-flame-curved me-1"></i>Streak: ${state.streak}x`;

            setTimeout(() => {
                state.currentQuestionIdx++;
                if (state.currentQuestionIdx >= GAME_CONFIG.questions.length) {
                    markTeamDone(state.myTeam, true);
                    return;
                }
                renderCurrentQuestion();
            }, 650);
        }

        function triggerBurstPull() {
            if (IS_SPECTATOR || state.isGameOver || state.stamina < 25) return;
            state.stamina = Math.max(0, state.stamina - 30);
            updateStaminaUI();
            const burstPower = Math.max(5, Math.round(GAME_CONFIG.gameplay.pullPower * 0.5));
            dispatchRopePull(state.myTeam, burstPower, 'BURST TARIK! ⚡');
        }

        function sendEmote(emoji) {
            if (IS_SPECTATOR) return;
            const myChar = state.characters.find(c => c.team === state.myTeam && c.isLeader);
            if (myChar) {
                myChar.emote = emoji;
                myChar.emoteTimer = 90;
            }
            SoundFX.playTone(620, 'sine', 0.1, 0.1);

            if (state.echoChannel && typeof state.echoChannel.whisper === 'function') {
                state.echoChannel.whisper('player-emote', {
                    player: state.playerName,
                    team: state.myTeam,
                    emote: emoji
                });
            }
        }

        function updateStaminaUI() {
            const label = document.getElementById('staminaLabel');
            const btn = document.getElementById('burstBtn');
            if (label) label.textContent = `${Math.round(state.stamina)}%`;
            if (btn) btn.style.opacity = state.stamina >= 25 ? '1' : '0.5';
        }

        function updateHudNumbers() {
            document.getElementById('redScoreDisplay').textContent = state.redScore;
            document.getElementById('blueScoreDisplay').textContent = state.blueScore;

            const norm = state.targetRopePos / 100;
            const pinPercent = 50 + (norm * 35);
            const redWidth = 100 - pinPercent;
            const blueWidth = pinPercent;

            document.getElementById('meterPin').style.left = `${pinPercent}%`;
            document.getElementById('meterRed').style.width = `${redWidth}%`;
            document.getElementById('meterBlue').style.width = `${blueWidth}%`;

            const statusStr = state.targetRopePos < -5
                ? `Unggul Merah (${Math.round(state.targetRopePos)})`
                : state.targetRopePos > 5
                    ? `Unggul Biru (+${Math.round(state.targetRopePos)})`
                    : `0 (Seimbang)`;
            document.getElementById('ropePosText').textContent = `Posisi Pita: ${statusStr}`;
        }

        /**
         * Soal habis: dulu soal diulang terus dan pertandingan hanya berakhir bila tali menyentuh ±100.
         * Kini setiap tim menjawab semua soal sekali; setelah KEDUA tim selesai, pemenang = tim yang
         * tali/pitanya unggul (seri bila tepat di tengah).
         */
        function markTeamDone(team, announce) {
            if (state.teamsDone[team]) return;
            state.teamsDone[team] = true;
            if (team === state.myTeam) {
                const container = document.getElementById('optionsContainer');
                if (container) container.innerHTML = '';
                document.getElementById('questionText').textContent = 'Kelompokmu sudah menjawab semua soal. Menunggu kelompok lawan selesai…';
                const feedbackEl = document.getElementById('feedbackStatus');
                if (feedbackEl) {
                    feedbackEl.className = 'text-info fw-bold';
                    feedbackEl.textContent = '✓ Semua soal selesai. Pemenang ditentukan dari posisi tali setelah kedua kelompok selesai.';
                }
                const turnBadge = document.getElementById('turnStatusBadge');
                if (turnBadge) {
                    turnBadge.className = 'badge bg-info text-dark fw-bold rounded-pill px-2.5 py-1';
                    turnBadge.textContent = '✓ SOAL SELESAI';
                }
            }
            if (announce && state.echoChannel && typeof state.echoChannel.whisper === 'function') {
                // Diulang beberapa kali agar tetap sampai walau koneksi sempat putus.
                [0, 1500, 4000].forEach((d) => setTimeout(() => {
                    try { state.echoChannel.whisper('team-done', { team }); } catch (e) {}
                }, d));
            }
            // Pratinjau guru: tim lawan berisi bot yang tidak menjawab soal → ikut selesai.
            if (state.roomId === 'DEMO99' && team === state.myTeam) {
                state.teamsDone.red = true;
                state.teamsDone.blue = true;
            }
            if (state.teamsDone.red && state.teamsDone.blue && !state.isGameOver) {
                const pos = state.targetRopePos;
                declareWinner(pos < 0 ? 'red' : pos > 0 ? 'blue' : 'draw');
            }
        }

        function checkWinCondition() {
            if (state.isGameOver) return;
            if (state.targetRopePos <= -100) {
                declareWinner('red');
            } else if (state.targetRopePos >= 100) {
                declareWinner('blue');
            }
        }

        function declareWinner(winnerTeam) {
            state.isGameOver = true;
            SoundFX.win();
            const modal = document.getElementById('winnerModal');
            const title = document.getElementById('winnerTitle');
            const desc = document.getElementById('winnerDesc');

            const byQuestions = state.teamsDone.red && state.teamsDone.blue && Math.abs(state.targetRopePos) < 100;
            if (winnerTeam === 'draw') {
                title.className = 'font-game mb-2 text-warning';
                title.textContent = '🤝 HASIL SERI!';
            } else if (winnerTeam === 'red') {
                title.className = 'font-game mb-2 text-danger';
                title.textContent = byQuestions ? '🔴 TIM MERAH MENANG!' : '🔴 TIM MERAH MENANG TELAK!';
            } else {
                title.className = 'font-game mb-2 text-primary';
                title.textContent = byQuestions ? '🔵 TIM BIRU MENANG!' : '🔵 TIM BIRU MENANG TELAK!';
            }

            const isPlayerWin = winnerTeam === state.myTeam;
            if (winnerTeam === 'draw') {
                desc.textContent = 'Semua soal sudah dijawab dan posisi tali tepat di tengah. Kedua kelompok sama kuat!';
            } else if (byQuestions) {
                desc.textContent = isPlayerWin
                    ? `Semua soal sudah dijawab. Selamat ${state.playerName}! Tali condong ke kelompokmu, jadi kelompokmu menang.`
                    : 'Semua soal sudah dijawab dan tali condong ke kelompok lawan. Tetap semangat!';
            } else {
                desc.textContent = isPlayerWin
                    ? `Selamat ${state.playerName}! Tim kamu berhasil menarik tambang melewati garis kemenangan dengan skor ${winnerTeam === 'red' ? state.redScore : state.blueScore} poin!`
                    : `Tim lawan berhasil menarik pita melewati batas. Tetap semangat dan balas di ronde berikutnya!`;
            }

            // Render Review List di Akhir Game
            const reviewList = document.getElementById('tarikTambangReviewList');
            const countEl = document.getElementById('tarikTambangReviewCount');
            if (countEl) countEl.textContent = `${state.answersHistory.length} Soal`;
            if (reviewList) {
                if (state.answersHistory.length === 0) {
                    reviewList.innerHTML = `<div class="p-2 text-secondary text-center">Belum ada jawaban tersimpan.</div>`;
                } else {
                    reviewList.innerHTML = state.answersHistory.map((item, idx) => `
                        <div class="p-2.5 rounded-3 mb-2 border ${item.isCorrect ? 'bg-success bg-opacity-10 border-success' : 'bg-danger bg-opacity-10 border-danger'} text-start">
                            <div class="d-flex justify-content-between align-items-start gap-1">
                                <span class="fw-bold text-white">#${idx + 1}. ${qmEsc(item.question)}</span>
                                <span class="badge ${item.isCorrect ? 'bg-success' : 'bg-danger'}">${item.isCorrect ? '✓ Benar' : '✗ Salah'}</span>
                            </div>
                            <div class="small text-light opacity-75 mt-1">
                                <div>Jawabanmu: <span class="fw-bold ${item.isCorrect ? 'text-success' : 'text-danger'}">${qmEsc(item.selectedOption)}</span></div>
                                <div class="text-success">Kunci: ✓ ${qmEsc(item.correctKey)}</div>
                            </div>
                            ${item.explanation ? `<div class="small text-secondary mt-1 pt-1 border-top border-secondary"><span class="text-warning">Pembahasan:</span> ${qmEsc(item.explanation)}</div>` : ''}
                        </div>
                    `).join('');
                }
            }

            modal.classList.remove('d-none');

            // Dispatch rekap hasil ke server
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (csrfToken && GAME_CONFIG.apiEndpoint) {
                fetch(GAME_CONFIG.apiEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        room: state.roomId,
                        winner: winnerTeam,
                        red_score: state.redScore,
                        blue_score: state.blueScore
                    })
                }).catch(err => console.log('Simpan hasil skipped:', err));
            }
        }

        function startBotSimulation() {
            stopBotSimulation();
            if (IS_SPECTATOR) return; // penonton tidak menjalankan bot yang ikut menarik tambang
            const diff = GAME_CONFIG.gameplay.botDifficulty;
            if (diff === 'off') return;

            const intervalMs = diff === 'easy' ? 3500 : diff === 'normal' ? 2200 : 1250;
            state.botTimer = setInterval(() => {
                if (state.isGameOver) return;
                if (!document.getElementById('lobbyModal').classList.contains('d-none')) return;
                if (!document.getElementById('configModal').classList.contains('d-none')) return;

                const randomTeam = Math.random() < 0.54 ? (state.myTeam === 'red' ? 'blue' : 'red') : state.myTeam;
                const botPower = Math.floor(Math.random() * 8) + 5;
                const botChars = state.characters.filter(c => c.team === randomTeam);
                if (botChars.length > 0) {
                    const pick = botChars[Math.floor(Math.random() * botChars.length)];
                    if (Math.random() < 0.4) {
                        pick.emote = ['💪', '🔥', '⚡', '😤'][Math.floor(Math.random() * 4)];
                        pick.emoteTimer = 60;
                    }
                }
                dispatchRopePull(randomTeam, botPower, `Bot ${randomTeam === 'red' ? 'Merah' : 'Biru'}`);
            }, intervalMs);
        }

        function stopBotSimulation() {
            if (state.botTimer) {
                clearInterval(state.botTimer);
                state.botTimer = null;
            }
        }


        function spawnDustParticles(team) {
            const w = canvas.width;
            const h = canvas.height;
            const groundY = h * 0.56;
            const baseX = team === 'red' ? w * 0.28 : w * 0.72;
            const isDayTheme = GAME_CONFIG.gameplay.arenaTheme !== 'stadion';

            for (let i = 0; i < 12; i++) {
                state.particles.push({
                    x: baseX + (Math.random() - 0.5) * 140,
                    y: groundY + 25 + (Math.random() - 0.5) * 15,
                    vx: (team === 'red' ? 1 : -1) * (Math.random() * 3 + 1),
                    vy: -Math.random() * 2.5 - 0.5,
                    radius: Math.random() * 6 + 3,
                    alpha: 0.85,
                    color: isDayTheme ? '#d6d3d1' : (team === 'red' ? '#fca5a5' : '#93c5fd')
                });
            }
        }

        function spawnFloatingText(x, y, text, color) {
            state.floatingTexts.push({
                x,
                y,
                text,
                color,
                alpha: 1,
                vy: -1.4
            });
        }

        // =========================================================
        // CANVAS 2D RENDERING & GAME LOOP (HARI KEMERDEKAAN 17 AGUSTUS)
        // =========================================================
        const canvas = document.getElementById('gameCanvas');
        const ctx = canvas.getContext('2d');

        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }
        window.addEventListener('resize', resizeCanvas);

        function drawArenaBackground(w, h) {
            const theme = GAME_CONFIG.gameplay.arenaTheme || 'kemerdekaan';
            const horizonY = h * 0.50;
            const centerX = w / 2;
            const pitY = h * 0.56;
            const maxPixelOffset = w * 0.16;

            if (theme === 'stadion') {
                // Tema Stadion Malam (Klasik)
                const skyGrad = ctx.createLinearGradient(0, 0, 0, horizonY);
                skyGrad.addColorStop(0, '#090d16');
                skyGrad.addColorStop(1, '#1e293b');
                ctx.fillStyle = skyGrad;
                ctx.fillRect(0, 0, w, horizonY);

                const turfGrad = ctx.createLinearGradient(0, horizonY, 0, h);
                turfGrad.addColorStop(0, '#14532d');
                turfGrad.addColorStop(0.35, '#166534');
                turfGrad.addColorStop(1, '#052e16');
                ctx.fillStyle = turfGrad;
                ctx.fillRect(0, horizonY, w, h - horizonY);
            } else {
                // 1. Langit Cerah Pagi/Siang Hari di Sekolah
                const skyGrad = ctx.createLinearGradient(0, 0, 0, horizonY);
                skyGrad.addColorStop(0, '#38bdf8');
                skyGrad.addColorStop(0.65, '#bae6fd');
                skyGrad.addColorStop(1, '#f0f9ff');
                ctx.fillStyle = skyGrad;
                ctx.fillRect(0, 0, w, horizonY);

                // Awan Berarak Pelan
                drawClouds(w, horizonY);

                // Pepohonan Rindang di Belakang Sekolah
                drawTrees(w, horizonY);

                // 2. Gedung Sekolah Indonesia (Atap Genteng Merah & Dinding Krem)
                drawSchoolBuilding(w, horizonY);

                // Tiang Bendera Merah Putih di Halaman Sekolah
                drawFlagpole(centerX, horizonY);

                // 3. Tekstur Lapangan Halaman Sekolah (Tanah Pasir & Rumput Pinggir)
                const fieldGrad = ctx.createLinearGradient(0, horizonY, 0, h);
                fieldGrad.addColorStop(0, '#84cc16');   // Rumput hijau tepi gedung
                fieldGrad.addColorStop(0.10, '#65a30d');
                fieldGrad.addColorStop(0.14, '#e7cba9'); // Lapangan tanah/pasir upacara
                fieldGrad.addColorStop(0.55, '#d6b288');
                fieldGrad.addColorStop(1, '#b88e5d');
                ctx.fillStyle = fieldGrad;
                ctx.fillRect(0, horizonY, w, h - horizonY);

                // Tekstur Bintik Pasir/Tanah Lapangan agar tidak polos
                ctx.fillStyle = 'rgba(120, 53, 15, 0.12)';
                for (let i = 0; i < 36; i++) {
                    const tx = ((i * 197) % w);
                    const ty = horizonY + 35 + ((i * 89) % (h - horizonY - 45));
                    ctx.fillRect(tx, ty, 5, 2.5);
                    ctx.fillRect((tx + 80) % w, ty + 6, 3, 3);
                }

                // Garis Kapur Putih Lapangan Tarik Tambang
                ctx.save();
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.55)';
                ctx.lineWidth = 3;
                ctx.beginPath();
                ctx.moveTo(w * 0.08, pitY - 28);
                ctx.lineTo(w * 0.92, pitY - 28);
                ctx.moveTo(w * 0.08, pitY + 42);
                ctx.lineTo(w * 0.92, pitY + 42);
                ctx.stroke();
                ctx.restore();

                // 4. Dekorasi Khas Lomba 17 Agustus (Jika tema Kemerdekaan)
                if (theme === 'kemerdekaan') {
                    drawIndependenceDecorations(w, horizonY, pitY);
                }
            }

            // Area Tengah (Garis Kapur Tengah & Lumpur Tipis Area Tarik)
            ctx.save();
            ctx.beginPath();
            ctx.ellipse(centerX, pitY + 18, w * 0.075, 20, 0, 0, Math.PI * 2);
            ctx.fillStyle = theme === 'stadion' ? '#451a03' : 'rgba(146, 64, 14, 0.35)';
            ctx.fill();
            ctx.lineWidth = 2.5;
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.75)';
            ctx.stroke();
            ctx.restore();

            // Garis Batas Menang Kiri & Kanan
            drawBoundaryLine(centerX - maxPixelOffset, horizonY, h, '#dc2626', 'Batas menang merah');
            drawBoundaryLine(centerX + maxPixelOffset, horizonY, h, '#2563eb', 'Batas menang biru');
        }

        function drawClouds(w, horizonY) {
            ctx.save();
            ctx.fillStyle = 'rgba(255, 255, 255, 0.82)';
            const drift = (state.animTick * 0.25) % (w + 200);
            const cloudPositions = [
                { x: (drift) - 100, y: horizonY * 0.22, s: 1 },
                { x: (drift + w * 0.4) % (w + 200) - 100, y: horizonY * 0.32, s: 0.8 },
                { x: (drift + w * 0.75) % (w + 200) - 100, y: horizonY * 0.18, s: 1.1 }
            ];
            cloudPositions.forEach(c => {
                ctx.beginPath();
                ctx.arc(c.x, c.y, 22 * c.s, 0, Math.PI * 2);
                ctx.arc(c.x + 18 * c.s, c.y - 6 * c.s, 26 * c.s, 0, Math.PI * 2);
                ctx.arc(c.x + 38 * c.s, c.y, 20 * c.s, 0, Math.PI * 2);
                ctx.fill();
            });
            ctx.restore();
        }

        function drawTrees(w, horizonY) {
            ctx.save();
            const treePositions = [0.06, 0.14, 0.86, 0.94];
            treePositions.forEach((pos, idx) => {
                const tx = w * pos;
                const ty = horizonY;
                ctx.fillStyle = '#78350f';
                ctx.fillRect(tx - 6, ty - 38, 12, 38);
                ctx.fillStyle = idx % 2 === 0 ? '#15803d' : '#16a34a';
                ctx.beginPath();
                ctx.arc(tx, ty - 52, 28, 0, Math.PI * 2);
                ctx.arc(tx - 18, ty - 42, 22, 0, Math.PI * 2);
                ctx.arc(tx + 18, ty - 42, 22, 0, Math.PI * 2);
                ctx.fill();
            });
            ctx.restore();
        }

        function drawSchoolBuilding(w, horizonY) {
            ctx.save();
            const bWidth = Math.min(w * 0.68, 760);
            const bHeight = 86;
            const bx = (w - bWidth) / 2;
            const by = horizonY - bHeight;

            // Dinding Sekolah
            ctx.fillStyle = '#fef3c7';
            ctx.strokeStyle = '#d97706';
            ctx.lineWidth = 2;
            ctx.fillRect(bx, by, bWidth, bHeight);
            ctx.strokeRect(bx, by, bWidth, bHeight);

            // Teras Bawah & Tiang Koridor Sekolah
            ctx.fillStyle = '#fde68a';
            ctx.fillRect(bx, by + bHeight - 14, bWidth, 14);

            // Jendela-jendela Ruang Kelas & Pintu Tengah
            const roomCount = 6;
            const step = bWidth / roomCount;
            for (let i = 0; i < roomCount; i++) {
                const rx = bx + i * step;
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(rx - 3, by + 6, 6, bHeight - 6);

                if (i === 2 || i === 3) {
                    ctx.fillStyle = '#78350f';
                    ctx.fillRect(rx + step * 0.3, by + 28, step * 0.4, bHeight - 28);
                } else {
                    ctx.fillStyle = '#38bdf8';
                    ctx.strokeStyle = '#ffffff';
                    ctx.lineWidth = 2;
                    ctx.fillRect(rx + step * 0.2, by + 22, step * 0.26, 30);
                    ctx.strokeRect(rx + step * 0.2, by + 22, step * 0.26, 30);

                    ctx.fillRect(rx + step * 0.54, by + 22, step * 0.26, 30);
                    ctx.strokeRect(rx + step * 0.54, by + 22, step * 0.26, 30);
                }
            }

            // Atap Genteng Merah Trapesium
            ctx.beginPath();
            ctx.moveTo(bx - 18, by + 4);
            ctx.lineTo(bx + 26, by - 34);
            ctx.lineTo(bx + bWidth - 26, by - 34);
            ctx.lineTo(bx + bWidth + 18, by + 4);
            ctx.closePath();
            const roofGrad = ctx.createLinearGradient(0, by - 34, 0, by + 4);
            roofGrad.addColorStop(0, '#991b1b');
            roofGrad.addColorStop(1, '#dc2626');
            ctx.fillStyle = roofGrad;
            ctx.fill();
            ctx.strokeStyle = '#7f1d1d';
            ctx.lineWidth = 2;
            ctx.stroke();

            // Papan Nama Sekolah / Spanduk Lomba di Gedung
            const bannerW = Math.min(bWidth * 0.52, 320);
            const bannerX = (w - bannerW) / 2;
            const bannerY = by + 4;
            ctx.fillStyle = '#dc2626';
            ctx.fillRect(bannerX, bannerY, bannerW, 20);
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(bannerX, bannerY, bannerW, 20);

            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 10px "Plus Jakarta Sans", sans-serif';
            ctx.textAlign = 'center';
            const bannerTitle = GAME_CONFIG.gameplay.arenaTheme === 'kemerdekaan'
                ? 'DIRGAHAYU RI • LOMBA TARIK TAMBANG SEKOLAH'
                : 'SD / SMP NEGERI NUSANTARA • ARENA KOMPETISI';
            ctx.fillText(bannerTitle, w / 2, bannerY + 14);
            ctx.restore();
        }

        function drawFlagpole(centerX, horizonY) {
            ctx.save();
            const poleBaseY = horizonY + 8;
            const poleTopY = horizonY - 145;

            // Umpak Tiang Bendera
            ctx.fillStyle = '#e2e8f0';
            ctx.fillRect(centerX - 14, poleBaseY - 8, 28, 8);
            ctx.fillStyle = '#94a3b8';
            ctx.fillRect(centerX - 18, poleBaseY - 3, 36, 5);

            // Tiang Putih
            ctx.strokeStyle = '#f8fafc';
            ctx.lineWidth = 4;
            ctx.beginPath();
            ctx.moveTo(centerX, poleBaseY - 8);
            ctx.lineTo(centerX, poleTopY);
            ctx.stroke();

            // Bendera Merah Putih Berkibar
            const wave = Math.sin(state.animTick * 0.12) * 4;
            const flagW = 46;
            const flagH = 28;

            ctx.fillStyle = '#ef4444';
            ctx.beginPath();
            ctx.moveTo(centerX + 2, poleTopY + 2);
            ctx.quadraticCurveTo(centerX + flagW * 0.5, poleTopY + wave, centerX + flagW, poleTopY + 2 - wave * 0.5);
            ctx.lineTo(centerX + flagW, poleTopY + flagH / 2 - wave * 0.5);
            ctx.quadraticCurveTo(centerX + flagW * 0.5, poleTopY + flagH / 2 + wave, centerX + 2, poleTopY + flagH / 2);
            ctx.closePath();
            ctx.fill();

            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.moveTo(centerX + 2, poleTopY + flagH / 2);
            ctx.quadraticCurveTo(centerX + flagW * 0.5, poleTopY + flagH / 2 + wave, centerX + flagW, poleTopY + flagH / 2 - wave * 0.5);
            ctx.lineTo(centerX + flagW, poleTopY + flagH - wave * 0.5);
            ctx.quadraticCurveTo(centerX + flagW * 0.5, poleTopY + flagH + wave, centerX + 2, poleTopY + flagH);
            ctx.closePath();
            ctx.fill();
            ctx.restore();
        }

        function drawIndependenceDecorations(w, horizonY, pitY) {
            ctx.save();
            // 1. Umbul-umbul Kiri & Kanan Halaman Sekolah
            const umbulPositions = [
                { x: w * 0.10, color: '#ef4444' },
                { x: w * 0.18, color: '#f59e0b' },
                { x: w * 0.82, color: '#3b82f6' },
                { x: w * 0.90, color: '#ef4444' }
            ];

            umbulPositions.forEach((u, i) => {
                const sway = Math.sin(state.animTick * 0.08 + i) * 5;
                const baseY = horizonY + 12;
                const topY = horizonY - 95;

                ctx.strokeStyle = '#fef08a';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.moveTo(u.x, baseY);
                ctx.quadraticCurveTo(u.x + sway * 0.5, (baseY + topY) / 2, u.x + sway, topY);
                ctx.stroke();

                ctx.fillStyle = u.color;
                ctx.beginPath();
                ctx.moveTo(u.x + sway, topY);
                ctx.lineTo(u.x + 14 + sway * 0.6, topY + 35);
                ctx.lineTo(u.x + 8, baseY - 12);
                ctx.lineTo(u.x, baseY - 12);
                ctx.closePath();
                ctx.fill();

                ctx.fillStyle = '#ffffff';
                ctx.beginPath();
                ctx.moveTo(u.x + 8, baseY - 12);
                ctx.lineTo(u.x + 14 + sway * 0.6, topY + 35);
                ctx.lineTo(u.x + 18 + sway * 0.6, topY + 42);
                ctx.lineTo(u.x + 11, baseY - 12);
                ctx.closePath();
                ctx.fill();
            });

            // 2. Rentengan Bendera Segitiga (Bunting Flags) Merah-Putih melintang di atas arena
            const ropeTopY = horizonY - 72;
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.75)';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(0, ropeTopY - 20);
            ctx.quadraticCurveTo(w / 2, ropeTopY + 28, w, ropeTopY - 20);
            ctx.stroke();

            const flagCount = 24;
            for (let i = 1; i < flagCount; i++) {
                const t = i / flagCount;
                const fx = t * w;
                const fy = (1 - t) * (1 - t) * (ropeTopY - 20) + 2 * (1 - t) * t * (ropeTopY + 28) + t * t * (ropeTopY - 20);

                ctx.fillStyle = i % 2 === 0 ? '#ef4444' : '#ffffff';
                ctx.beginPath();
                ctx.moveTo(fx - 7, fy);
                ctx.lineTo(fx + 7, fy);
                ctx.lineTo(fx, fy + 16);
                ctx.closePath();
                ctx.fill();
            }
            ctx.restore();
        }

        function drawBoundaryLine(x, topY, bottomY, color, label) {
            ctx.save();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 6;
            ctx.setLineDash([12, 8]);
            ctx.beginPath();
            ctx.moveTo(x, topY + 14);
            ctx.lineTo(x, topY + 135);
            ctx.stroke();

            ctx.strokeStyle = color;
            ctx.lineWidth = 3;
            ctx.beginPath();
            ctx.moveTo(x, topY + 14);
            ctx.lineTo(x, topY + 135);
            ctx.stroke();
            ctx.setLineDash([]);

            ctx.font = 'bold 10px "Plus Jakarta Sans", sans-serif';
            const labelW = ctx.measureText(label).width + 18;
            ctx.fillStyle = color;
            ctx.beginPath();
            ctx.roundRect(x - labelW / 2, topY + 140, labelW, 20, 10);
            ctx.fill();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 1.5;
            ctx.stroke();

            ctx.fillStyle = '#ffffff';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(label, x, topY + 150.5);
            ctx.restore();
        }

        // Pose tarik: tampak samping menghadap tengah, badan condong ke belakang, kedua tangan di tali.
        // Titik (x, y) = pijakan kaki di tanah. HAND_LOCAL = posisi genggaman sebelum dicondongkan.
        const HAND_LOCAL = { x: 26, y: -40 };

        function leanFor(char) {
            const base = 0.32 + Math.sin(state.animTick * 0.15 + char.index) * 0.04;
            return base + (state.pullFlashTimer > 0 ? 0.08 : 0);
        }

        // Posisi genggaman (relatif pijakan) setelah badan dicondongkan.
        function gripOffset(char, scale) {
            const dir = char.team === 'red' ? 1 : -1;
            const a = -dir * leanFor(char);
            const hx = dir * HAND_LOCAL.x;
            const hy = HAND_LOCAL.y;
            return {
                x: (hx * Math.cos(a) - hy * Math.sin(a)) * scale,
                y: (hx * Math.sin(a) + hy * Math.cos(a)) * scale
            };
        }

        function nameHash(text) {
            let h = 0;
            const s = String(text || '');
            for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
            return h;
        }

        function drawChibiCharacter(char, x, y, scale = 1) {
            const dir = char.team === 'red' ? 1 : -1;
            const lean = leanFor(char);
            const look = nameHash(char.name);
            const hijab = look % 3 === 1;
            const skin = ['#c68a5c', '#a0673f', '#8d5534', '#b07548'][look % 4];
            const hair = '#1f140c';
            const O = '#1b1410';
            const shirt = char.color;
            const shirtDark = char.team === 'red' ? '#991b1b' : '#1e3a8a';
            const pants = char.team === 'red' ? '#1f2937' : '#0f172a';
            const strain = state.pullFlashTimer > 0;
            const step = Math.sin(state.animTick * 0.22 + char.index) * 1.5;

            ctx.save();
            ctx.translate(x, y);

            // Bayangan di tanah
            ctx.fillStyle = 'rgba(69, 26, 3, 0.3)';
            ctx.beginPath();
            ctx.ellipse(-dir * 6 * scale, 2, 22 * scale, 5 * scale, 0, 0, Math.PI * 2);
            ctx.fill();

            ctx.scale(scale, scale);
            ctx.rotate(-dir * lean);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';

            // Kaki: depan menahan (lurus ke arah tengah), belakang menekuk
            const legs = [
                { hip: [-dir * 3, -30], knee: [dir * 10, -16], foot: [dir * 18 + step, 0] },
                { hip: [dir * 3, -30], knee: [-dir * 2, -14], foot: [-dir * 6 - step, 0] }
            ];
            legs.forEach((leg) => {
                ctx.strokeStyle = O;
                ctx.lineWidth = 10;
                ctx.beginPath();
                ctx.moveTo(...leg.hip); ctx.lineTo(...leg.knee); ctx.lineTo(...leg.foot);
                ctx.stroke();
                ctx.strokeStyle = pants;
                ctx.lineWidth = 7;
                ctx.stroke();
                // Sepatu
                ctx.fillStyle = O;
                ctx.beginPath();
                ctx.roundRect(leg.foot[0] - 6 + dir * 2, leg.foot[1] - 4, 13, 6, 3);
                ctx.fill();
                ctx.fillStyle = '#f8fafc';
                ctx.fillRect(leg.foot[0] - 4 + dir * 2, leg.foot[1] - 1, 9, 2);
            });

            // Badan: kaos olahraga warna tim
            ctx.fillStyle = O;
            ctx.beginPath();
            ctx.roundRect(-12, -62, 24, 36, 8);
            ctx.fill();
            ctx.fillStyle = shirt;
            ctx.beginPath();
            ctx.roundRect(-10, -60, 20, 32, 6);
            ctx.fill();
            ctx.fillStyle = shirtDark;
            ctx.fillRect(-10, -33, 20, 5);
            ctx.fillStyle = 'rgba(255,255,255,0.9)';
            ctx.fillRect(dir > 0 ? 4 : -7, -58, 3, 24);

            // Kepala
            const headX = dir * 2;
            const headY = -74;
            ctx.fillStyle = O;
            ctx.beginPath();
            ctx.arc(headX, headY, 13, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = skin;
            ctx.beginPath();
            ctx.arc(headX, headY, 11, 0, Math.PI * 2);
            ctx.fill();

            if (hijab) {
                // Kerudung putih menutup kepala hingga bahu, wajah terbuka ke arah tengah
                ctx.fillStyle = '#f1f5f9';
                ctx.beginPath();
                ctx.arc(headX, headY, 13, 0, Math.PI * 2);
                ctx.fill();
                ctx.fillStyle = '#f1f5f9';
                ctx.beginPath();
                ctx.moveTo(headX - dir * 12, headY);
                ctx.lineTo(headX - dir * 12, headY + 20);
                ctx.lineTo(headX + dir * 8, headY + 18);
                ctx.lineTo(headX + dir * 6, headY + 8);
                ctx.closePath();
                ctx.fill();
                ctx.strokeStyle = 'rgba(15,23,42,0.35)';
                ctx.lineWidth = 1.5;
                ctx.stroke();
                ctx.fillStyle = skin;
                ctx.beginPath();
                ctx.ellipse(headX + dir * 5, headY + 1, 6, 8, 0, 0, Math.PI * 2);
                ctx.fill();
            } else {
                // Rambut pendek + ikat kepala merah-putih
                ctx.fillStyle = hair;
                ctx.beginPath();
                ctx.arc(headX, headY - 2, 11, Math.PI, Math.PI * 2);
                ctx.fill();
                ctx.fillRect(headX - dir * 11 - (dir > 0 ? 0 : 6), headY - 3, 6, 8);
                ctx.fillStyle = '#ef4444';
                ctx.fillRect(headX - 11, headY - 6, 22, 3);
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(headX - 11, headY - 3, 22, 2);
                // Ujung ikat kepala berkibar di belakang
                const flap = Math.sin(state.animTick * 0.3 + char.index) * 2;
                ctx.fillStyle = '#ef4444';
                ctx.fillRect(headX - dir * 15 - 3, headY - 5 + flap, 6, 3);
            }

            // Wajah menghadap tengah
            ctx.fillStyle = '#0f172a';
            ctx.beginPath();
            ctx.arc(headX + dir * 6, headY - 1, 1.8, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = 'rgba(244,114,182,0.55)';
            ctx.beginPath();
            ctx.arc(headX + dir * 3, headY + 4, 2.2, 0, Math.PI * 2);
            ctx.fill();
            ctx.strokeStyle = '#7c2d12';
            ctx.lineWidth = 1.6;
            ctx.beginPath();
            if (strain) {
                ctx.moveTo(headX + dir * 4, headY + 6); ctx.lineTo(headX + dir * 9, headY + 6);
            } else {
                ctx.arc(headX + dir * 7, headY + 5, 2.5, 0.1 * Math.PI, 0.9 * Math.PI);
            }
            ctx.stroke();

            // Lengan lurus ke tali; tangan di titik genggam
            const sx = dir * 4;
            const sy = -54;
            ctx.strokeStyle = O;
            ctx.lineWidth = 8;
            ctx.beginPath();
            ctx.moveTo(sx, sy); ctx.lineTo(dir * HAND_LOCAL.x, HAND_LOCAL.y);
            ctx.stroke();
            ctx.strokeStyle = skin;
            ctx.lineWidth = 5;
            ctx.stroke();
            ctx.strokeStyle = shirt;
            ctx.lineWidth = 6;
            ctx.beginPath();
            ctx.moveTo(sx, sy); ctx.lineTo(sx + dir * 7, sy + 3);
            ctx.stroke();
            ctx.fillStyle = O;
            ctx.beginPath();
            ctx.arc(dir * HAND_LOCAL.x, HAND_LOCAL.y, 5, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = skin;
            ctx.beginPath();
            ctx.arc(dir * HAND_LOCAL.x, HAND_LOCAL.y, 3.5, 0, Math.PI * 2);
            ctx.fill();

            ctx.restore();

            // Papan nama di atas kepala (pemain sendiri disorot kuning)
            const isMe = char.isLeader && char.team === state.myTeam && !IS_SPECTATOR;
            const tagY = y - 100 * scale;
            ctx.save();
            ctx.font = isMe ? '800 11px "Plus Jakarta Sans", sans-serif' : '700 10px "Plus Jakarta Sans", sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            // Nama depan saja (maks. 10 huruf) agar papan nama tidak bertumpuk.
            const first = String(char.name || '').trim().split(/\s+/)[0] || 'Murid';
            const label = first.length > 10 ? first.slice(0, 9) + '…' : first;
            const textWidth = ctx.measureText(label).width + 14;
            ctx.fillStyle = isMe ? '#fbbf24' : 'rgba(15, 23, 42, 0.8)';
            ctx.beginPath();
            ctx.roundRect(x - dir * 18 * scale - textWidth / 2, tagY - 9, textWidth, 18, 9);
            ctx.fill();
            ctx.fillStyle = isMe ? '#1c1917' : '#ffffff';
            ctx.fillText(label, x - dir * 18 * scale, tagY + 0.5);

            if (char.emote && char.emoteTimer > 0) {
                char.emoteTimer--;
                ctx.font = '22px sans-serif';
                ctx.fillText(char.emote, x - dir * 18 * scale, tagY - 22 - (60 - char.emoteTimer) * 0.15);
            }
            ctx.restore();
        }

        function drawRopeAndTeams(w, h) {
            const centerX = w / 2;
            const ropeY = h * 0.56;
            const maxPixelOffset = w * 0.16;

            state.ropePos += (state.targetRopePos - state.ropePos) * 0.12;
            const pixelShift = (state.ropePos / 100) * maxPixelOffset;
            const currentFlagX = centerX + pixelShift;

            state.playerOffset.x *= 0.9;
            state.playerOffset.y *= 0.9;

            const ropeLeftEnd = Math.max(40, currentFlagX - w * 0.38);
            const ropeRightEnd = Math.min(w - 40, currentFlagX + w * 0.38);

            ctx.save();
            ctx.beginPath();
            ctx.moveTo(ropeLeftEnd, ropeY);
            const sag = Math.sin(state.animTick * 0.2) * 3;
            ctx.quadraticCurveTo(currentFlagX, ropeY + sag, ropeRightEnd, ropeY);
            ctx.lineWidth = state.pullFlashTimer > 0 ? 13 : 10;
            ctx.strokeStyle = state.pullFlashTimer > 0 ? '#fde047' : '#d97706';
            ctx.lineCap = 'round';
            ctx.stroke();

            // Detail lilitan tambang
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#78350f';
            for (let rx = ropeLeftEnd + 15; rx < ropeRightEnd - 15; rx += 16) {
                ctx.beginPath();
                ctx.moveTo(rx - 4, ropeY - 4);
                ctx.lineTo(rx + 4, ropeY + 4);
                ctx.stroke();
            }
            ctx.restore();

            if (state.pullFlashTimer > 0) state.pullFlashTimer--;

            // Pita Penanda Tengah Tambang (Red/Gold Ribbon)
            ctx.save();
            ctx.fillStyle = '#fbbf24';
            ctx.beginPath();
            ctx.moveTo(currentFlagX, ropeY - 6);
            ctx.lineTo(currentFlagX - 12, ropeY + 26);
            ctx.lineTo(currentFlagX, ropeY + 20);
            ctx.lineTo(currentFlagX + 12, ropeY + 26);
            ctx.closePath();
            ctx.fill();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.restore();

            // Gambar semua anggota kelompok di sepanjang tali
            const perTeam = Math.max(1, ...['red', 'blue'].map((t) => state.characters.filter((c) => c.team === t).length));
            const spacing = Math.min(62, (w * 0.3) / perTeam);

            const charScale = w < 768 ? 0.85 : 1.15;
            // Gambar dari ujung tali ke tengah supaya pemain terdepan berada paling atas.
            [...state.characters].sort((a, b) => b.index - a.index).forEach((char) => {
                const isRed = char.team === 'red';
                const baseDist = 60 + (char.index * spacing);
                const gripX = isRed ? (currentFlagX - baseDist) : (currentFlagX + baseDist);
                const grip = gripOffset(char, charScale);
                let charX = gripX - grip.x;
                let charY = ropeY - grip.y;

                if (char.isLeader && char.team === state.myTeam) {
                    charX += state.playerOffset.x;
                }

                drawChibiCharacter(char, charX, charY, charScale);
            });
        }

        function drawParticlesAndFloatingText() {
            // Dust particles
            for (let i = state.particles.length - 1; i >= 0; i--) {
                const p = state.particles[i];
                p.x += p.vx;
                p.y += p.vy;
                p.alpha -= 0.025;

                if (p.alpha <= 0) {
                    state.particles.splice(i, 1);
                    continue;
                }

                ctx.save();
                ctx.globalAlpha = p.alpha;
                ctx.fillStyle = p.color;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }

            // Floating notifications
            for (let i = state.floatingTexts.length - 1; i >= 0; i--) {
                const ft = state.floatingTexts[i];
                ft.y += ft.vy;
                ft.alpha -= 0.02;

                if (ft.alpha <= 0) {
                    state.floatingTexts.splice(i, 1);
                    continue;
                }

                ctx.save();
                ctx.globalAlpha = ft.alpha;
                ctx.font = 'bold 16px "Fredoka", sans-serif';
                ctx.textAlign = 'center';
                ctx.fillStyle = ft.color;
                ctx.shadowColor = 'rgba(0,0,0,0.8)';
                ctx.shadowBlur = 6;
                ctx.fillText(ft.text, ft.x, ft.y);
                ctx.restore();
            }
        }

        function animateLoop() {
            state.animTick++;

            if (!state.isGameOver && state.stamina < 100) {
                state.stamina = Math.min(100, state.stamina + 0.18);
                if (state.animTick % 10 === 0) updateStaminaUI();
            }

            ctx.clearRect(0, 0, canvas.width, canvas.height);
            drawArenaBackground(canvas.width, canvas.height);
            drawRopeAndTeams(canvas.width, canvas.height);
            drawParticlesAndFloatingText();

            requestAnimationFrame(animateLoop);
        }

        // =========================================================
        // MODALS & CONFIG HANDLERS
        // =========================================================
        function openLobbyModal() {
            if (IS_SPECTATOR) return; // guru tidak memilih tim
            document.getElementById('inputPlayerName').value = state.playerName;
            document.getElementById('inputPlayerName').readOnly = IDENTITY_LOCKED;
            highlightTeamButton(state.myTeam);
            document.getElementById('lobbyModal').classList.remove('d-none');
        }

        function closeLobbyModal() {
            document.getElementById('lobbyModal').classList.add('d-none');
        }

        function selectTeam(team) {
            if (IDENTITY_LOCKED) { alert('Tim ditentukan oleh guru dan tidak dapat diganti selama sesi.'); return; }
            state.myTeam = team;
            highlightTeamButton(team);
        }

        function highlightTeamButton(team) {
            const btnRed = document.getElementById('btnSelectRed');
            const btnBlue = document.getElementById('btnSelectBlue');
            if (team === 'red') {
                btnRed.className = 'btn btn-danger w-100 py-3 rounded-4 text-center font-game shadow-lg';
                btnBlue.className = 'btn btn-outline-primary w-100 py-3 rounded-4 text-center font-game';
            } else {
                btnBlue.className = 'btn btn-primary w-100 py-3 rounded-4 text-center font-game shadow-lg';
                btnRed.className = 'btn btn-outline-danger w-100 py-3 rounded-4 text-center font-game';
            }
        }

        function saveLobbySelection() {
            const name = document.getElementById('inputPlayerName').value.trim();
            if (name && !IDENTITY_LOCKED) state.playerName = name;
            initCharacters();
            closeLobbyModal();
        }

        function openConfigModal() {
            document.getElementById('cfgEnableBackend').checked = GAME_CONFIG.useLaravelBackend;
            document.getElementById('cfgApiUrl').value = GAME_CONFIG.apiEndpoint;
            document.getElementById('cfgChannelName').value = GAME_CONFIG.reverb.channelPrefix;
            document.getElementById('cfgPullPower').value = GAME_CONFIG.gameplay.pullPower;
            document.getElementById('cfgPenaltyPower').value = GAME_CONFIG.gameplay.penaltyPower;
            document.getElementById('cfgTeamSize').value = GAME_CONFIG.gameplay.teamSize;
            document.getElementById('cfgArenaTheme').value = GAME_CONFIG.gameplay.arenaTheme;
            document.getElementById('cfgBotDifficulty').value = GAME_CONFIG.gameplay.botDifficulty;
            document.getElementById('cfgQuestionsJson').value = JSON.stringify(GAME_CONFIG.questions, null, 2);

            document.getElementById('configModal').classList.remove('d-none');
        }

        function closeConfigModal() {
            document.getElementById('configModal').classList.add('d-none');
        }

        function switchConfigTab(tabId, btn) {
            document.querySelectorAll('.config-tab-pane').forEach(el => el.classList.add('d-none'));
            document.getElementById(tabId).classList.remove('d-none');
            document.querySelectorAll('#configTabs .nav-link').forEach(el => el.classList.remove('active'));
            btn.classList.add('active');
        }

        function saveCustomConfig() {
            GAME_CONFIG.useLaravelBackend = document.getElementById('cfgEnableBackend').checked;
            GAME_CONFIG.apiEndpoint = document.getElementById('cfgApiUrl').value.trim();
            GAME_CONFIG.reverb.channelPrefix = document.getElementById('cfgChannelName').value.trim();
            GAME_CONFIG.gameplay.pullPower = Number(document.getElementById('cfgPullPower').value) || 14;
            GAME_CONFIG.gameplay.penaltyPower = Number(document.getElementById('cfgPenaltyPower').value) || 6;
            GAME_CONFIG.gameplay.teamSize = Math.max(1, Math.min(8, Number(document.getElementById('cfgTeamSize').value) || 4));
            GAME_CONFIG.gameplay.arenaTheme = document.getElementById('cfgArenaTheme').value;
            GAME_CONFIG.gameplay.botDifficulty = document.getElementById('cfgBotDifficulty').value;

            try {
                const parsedQ = JSON.parse(document.getElementById('cfgQuestionsJson').value);
                if (Array.isArray(parsedQ) && parsedQ.length > 0) {
                    GAME_CONFIG.questions = parsedQ;
                }
            } catch (e) {
                console.warn('JSON Soal tidak valid, menggunakan soal sebelumnya.');
            }

            initCharacters();
            renderCurrentQuestion();
            setupReverbWebSocket();
            closeConfigModal();
        }

        function resetMatchState() {
            state.ropePos = 0;
            state.targetRopePos = 0;
            state.redScore = 0;
            state.blueScore = 0;
            state.streak = 0;
            state.stamina = 100;
            state.answersHistory = [];
            state.isGameOver = false;
            state.currentQuestionIdx = 0;
            state.teamsDone = { red: false, blue: false };
            updateHudNumbers();
            updateStaminaUI();
            document.getElementById('winnerModal').classList.add('d-none');
            document.getElementById('configModal').classList.add('d-none');
            renderCurrentQuestion();
        }

        window.onload = function () {
            resizeCanvas();
            initCharacters();
            renderCurrentQuestion();
            updateHudNumbers();
            setupReverbWebSocket();
            animateLoop();
        };
    </script>

    <!-- Host Leaderboard & Controls -->
    @include('game.partials.host-game-controls')
    @include('game.partials.hud', ['hud' => [
        'name' => $pName ?? $playerName ?? 'Pemain',
        'subSource' => '#playerIdentityBadge',
        'stats' => [
            ['label' => 'Tim Merah', 'source' => '#redScoreDisplay', 'value' => '0'],
            ['label' => 'Tim Biru', 'source' => '#blueScoreDisplay', 'value' => '0'],
            ['label' => 'Posisi pita', 'source' => '#ropePosText', 'strip' => '^Posisi Pita:?', 'value' => '0'],
        ],
        'buttons' => [
            ['icon' => 'users', 'label' => 'Pilih tim', 'target' => '#btnOpenTeamPicker'],
            ['icon' => 'settings', 'label' => 'Konfigurasi', 'target' => '#btnOpenGameConfig'],
        ],
        // Baris atas lama digantikan HUD; meteran tarikan tetap tampil tepat di bawah HUD.
        'hide' => ['.hud-top > div:first-child'],
        'belowHud' => ['.hud-top'],
        // HP: nampan tenaga/emote jadi baris mendatar di atas panel soal (tidak menimpa pilihan jawaban)
        'css' => '@media (max-width:640px){body.has-qm-hud .action-tray{flex-direction:row !important;top:auto !important;right:50% !important;transform:translateX(50%);bottom:calc(var(--tt-quiz-h, 270px) + 14px) !important;gap:8px} body.has-qm-hud .action-tray #staminaLabel{align-self:center} body.has-qm-hud #quizPanel #playerIdentityBadge{display:none}}',
    ]])
    <script>
        // Tinggi panel soal → --tt-quiz-h, agar nampan tenaga di HP selalu tepat di atas panel soal.
        (function () {
            var panel = document.getElementById('quizPanel');
            if (!panel || !window.ResizeObserver) return;
            new ResizeObserver(function () {
                document.documentElement.style.setProperty('--tt-quiz-h', Math.ceil(panel.getBoundingClientRect().height + 8) + 'px');
            }).observe(panel);
        })();
    </script>
</body>
</html>
