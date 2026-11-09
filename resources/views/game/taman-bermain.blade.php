@php
    $themeMode = $room->game_mode ?? 'taman_bermain';
    $themeTitle = 'Taman Bermain';
    $assetSub = '3x';
    if ($themeMode === 'taman_pantai') {
        $themeTitle = 'Pantai Tropis';
        $assetSub = 'tema_pantai/3x';
    } elseif ($themeMode === 'taman_sekolah') {
        $themeTitle = 'Lingkungan Sekolah';
        $assetSub = 'tema_sekolah/3x';
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>window.qmEsc = window.qmEsc || function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"}[c]; }); };</script>
    <title>🎪 Taman Petualangan ({{ $themeTitle }}) - {{ $room->title ?? $room->quiz_title ?? 'SMP' }} | QuizMaster</title>
    @include('partials.prevent-back-cache')
    @include('partials.broadcasting-config')
    <script src="{{ asset('js/net-smooth.js') }}?v={{ @filemtime(public_path('js/net-smooth.js')) }}"></script>
    @vite(['resources/js/app.js'])

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Confetti Library -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Tailwind CSS (Support CDN) -->
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>

    <!-- 1. Playground Styles -->
    @include('game.playground.styles')
</head>
<body>
    <!-- Game Canvas (ZEP 2D Playground) -->
    <canvas id="playgroundCanvas"></canvas>

    <!-- 2. Playground HUD (Header, Quest Tracker, Emotes, Hints, Touch Controls) -->
    @include('game.playground.hud')

    <!-- 3. Playground Modals (Quiz Challenge, Victory, Avatar Customizer) -->
    @include('game.playground.modals')
    @include('partials.game.student-evaluation-modal')

    <!-- Room and Question Data from Teacher -->
    <script>
        const ROOM_DATA = {
            code: "{{ $room->code ?? $room->room_code ?? '682910' }}",
            title: "{{ $room->title ?? $room->quiz_title ?? 'Taman Petualangan' }}",
            subject: "{{ $room->subject ?? 'Materi SMP' }}",
            timeLimit: {{ (int) ($room->time_limit ?? 30) }}
        };

        const THEME_MODE = "{{ $themeMode }}";
        const ASSET_BASE = "{{ asset('asset-taman-kuis/' . $assetSub) }}";
        const COMMON_ASSET_BASE = "{{ asset('asset-taman-kuis/3x') }}";
        const QUESTIONS = @json($questions ?? []);
        const INITIAL_PLAYERS = @json($roomPlayers ?? []);
        const CURRENT_PLAYER_NAME = "{{ $playerName ?? 'Siswa' }}";
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const MY_PLAYER_ID = "{{ auth()->check() ? 'host-' . auth()->id() : (session('participant_id') ? (string) session('participant_id') : 'p_' . uniqid()) }}";
        const IS_HOST = {{ !empty($isHost) ? 'true' : 'false' }};
        // Mode penonton: guru di sesi asli hanya melihat & mengawasi, tidak bermain (demo tetap bisa dimainkan).
        const IS_SPECTATOR = IS_HOST && !!ROOM_DATA.code && ROOM_DATA.code !== 'DEMO99';
// Sub-Room / Multi-Arena: murid hanya melihat teman di arena yang sama (data dari server).
const SUB_ROOMS_ON = {{ (! empty($room->sub_rooms_enabled) && (int) ($room->sub_rooms_count ?? 1) > 1) ? 'true' : 'false' }};
const SUB_ROOMS_COUNT = {{ max(1, (int) ($room->sub_rooms_count ?? 1)) }};
const MY_ARENA = {{ max(1, (int) ($room->arena_id ?? 1)) }};
    </script>

    <!-- 4. Pure Web Audio Synthesizer -->
    @include('game.playground.audio')

    <!-- 5. 2D Canvas Game Engine -->
    @include('game.playground.engine')

    <!-- Boot Playground Game -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.gamePlayground = new PlaygroundEngine();
        });
    </script>

    <!-- Host Leaderboard & Controls -->
    @include('game.partials.host-game-controls')
    @include('game.partials.hud', ['hud' => [
        'name' => $playerName ?? 'Pemain',
        'stats' => !empty($isHost) ? [] : [['label' => 'Bintang', 'source' => '#scoreDisplay', 'value' => '0']],
        'buttons' => [
            ['icon' => 'users', 'label' => 'Ganti avatar', 'target' => '#btnOpenAvatarModal'],
            ['icon' => 'volume', 'label' => 'Suara', 'target' => '#btnToggleAudio'],
            ['icon' => 'maximize', 'label' => 'Layar penuh', 'target' => '#btnToggleFullscreen'],
        ],
        'hide' => ['.top-hud-bar .player-profile-badge', '.top-hud-bar .stats-hud'],
        'more' => ['.top-hud-bar .quest-tracker', '.bottom-hud-bar .emotes-toolbar', '.bottom-hud-bar .minimap-radar-box'],
        // Pelacak "Pos Kuis" tetap di tengah, tepat di bawah HUD
        'css' => 'body.has-qm-hud .hud-layer{padding-top:calc(var(--qm-hud-h) + 2px) !important} body.has-qm-hud .top-hud-bar{justify-content:center !important}',
    ]])

    @if(!empty($isHost))
    <style>
        @media (min-width: 768px) {
            .top-hud-bar {
                padding-right: 370px !important;
            }
        }
        @media (max-width: 767px) {
            .top-hud-bar {
                top: 50px !important;
            }
        }
    </style>
    @endif
</body>
</html>
