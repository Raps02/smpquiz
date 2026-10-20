<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>🚀 Among Us: Task to Quiz - {{ $room->title ?? $room->quiz_title ?? 'The Skeld SMP' }} | QuizMaster</title>
    @include('partials.broadcasting-config')
    @vite(['resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800;900&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Canvas Confetti CDN -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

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
                            yellow: '#EAB308',
                            yellowHover: '#CA8A04',
                            dark: '#0F172A',
                        }
                    }
                }
            }
        }
    </script>

    <!-- 1. Game Specific Styles -->
    @include('game.among-us.partials.styles')
</head>
<body class="bg-slate-950 font-sans text-white antialiased overflow-hidden select-none">

    <!-- 2. Game Canvas (The Skeld 2D Spacecraft) -->
    <canvas id="gameCanvas"></canvas>

    <!-- 3. Ambient Overlays -->
    <div class="vignette-overlay"></div>
    <div class="sabotage-overlay"></div>

    <!-- 3B. PROJECTOR RAID ARENA (Format 2: Projector Raid Battle Display) -->
    <div id="projectorRaidArena" class="hidden fixed inset-0 z-10 flex-col justify-between p-6 sm:p-10 pointer-events-none transition-opacity duration-300">
        <!-- Floating Battle Notifications Ticker -->
        <div id="raidBattleFeed" class="absolute top-28 left-1/2 -translate-x-1/2 z-10 flex flex-col items-center gap-2 pointer-events-none">
            <!-- Dynamic attack hits -->
        </div>

        <!-- Middle Arena: Crewmates vs Boss Guru Impostor -->
        <div class="relative w-full flex-1 flex items-end justify-between pb-8">
            <!-- Left: Registered Student Crewmates Squad -->
            <div class="w-1/2 flex flex-col gap-3 pointer-events-auto">
                <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-cyan-400">
                    <i data-lucide="shield" class="w-4 h-4"></i>
                    <span>Pasukan Crewmate Siswa (<span id="raidCrewCount">0</span> Siswa)</span>
                </div>
                <div id="crewmateGrid" class="flex flex-wrap gap-4 max-h-[50vh] overflow-y-auto items-end p-4 rounded-3xl bg-slate-900/80 border border-slate-800 backdrop-blur-md shadow-2xl">
                    <!-- Dynamic crewmate cards -->
                </div>
            </div>

            <!-- Right: Boss Guru Impostor -->
            <div id="impostorBoss" class="text-center transition-transform duration-150 pointer-events-auto flex flex-col items-center mr-4">
                <div class="w-64 bg-red-950/90 border-2 border-red-500/70 p-3 rounded-2xl mb-3 shadow-2xl backdrop-blur-md">
                    <div class="flex items-center justify-between text-xs font-black uppercase tracking-wider text-red-300 mb-1">
                        <span>Boss Guru (Impostor)</span>
                        <span id="raidBossHpText" class="font-mono text-red-400">100%</span>
                    </div>
                    <div class="w-full bg-black/70 h-4 rounded-full p-0.5 overflow-hidden border border-red-900/50">
                        <div id="bossHpBar" class="bg-gradient-to-r from-red-600 via-rose-500 to-red-600 h-full w-full rounded-full transition-all duration-300 shadow-lg shadow-red-500/50"></div>
                    </div>
                </div>

                <div class="relative">
                    <img id="bossSprite" src="{{ asset('assets/amongus/impostor_boss.png') }}" class="w-56 h-auto drop-shadow-[0_15px_30px_rgba(239,68,68,0.4)] transition-transform select-none" alt="Boss Guru Impostor">
                    <div id="bossDamageText" class="absolute -top-4 -right-4 font-mono text-3xl font-black text-yellow-300 animate-ping hidden">-20 HP</div>
                </div>
            </div>
        </div>

        @if(!empty($isHost))
        <!-- Bottom Host Quick Toolbar for Classroom Projector -->
        <div class="pointer-events-auto flex items-center justify-center gap-4 bg-slate-900/90 border border-slate-800 px-6 py-3 rounded-2xl backdrop-blur-md shadow-2xl mx-auto">
            <button type="button" id="btnHostTriggerSabotage" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-black uppercase tracking-wider transition-all shadow-md active:scale-95">
                <i data-lucide="flame" class="w-4 h-4"></i>
                <span>Picu Sabotase (45s)</span>
            </button>
            <button type="button" id="btnHostEmergencyMeeting" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-black uppercase tracking-wider transition-all shadow-md active:scale-95">
                <i data-lucide="triangle-alert" class="w-4 h-4"></i>
                <span>Panggil Emergency</span>
            </button>
        </div>
        @endif
    </div>

    <!-- 4. Heads Up Display (HUD) -->
    @include('game.among-us.partials.hud')

    <!-- 5. Mobile Touch Controls & Keyboard Layer -->
    @include('game.among-us.partials.controls')

    <!-- 6. Modals (Task Quiz, Color Customizer, Sabotage, Victory) -->
    @include('game.among-us.partials.modals')

    <!-- 7. Injected Backend Data -->
    <script>
        const ROOM_DATA = {
            code: "{{ $room->code ?? $room->room_code ?? 'SKELD99' }}",
            title: "{{ $room->title ?? $room->quiz_title ?? 'Among Us: Task to Quiz' }}",
            subject: "{{ $room->subject ?? 'Materi SMP Islam Parung' }}",
            timeLimit: {{ (int) ($room->time_limit ?? 30) }}
        };

        const QUESTIONS = @json($questions ?? []);
        const CURRENT_PLAYER_NAME = "{{ $playerName ?? 'Pemain Murid' }}";
        const IS_HOST = {{ !empty($isHost) ? 'true' : 'false' }};
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const MY_PLAYER_ID = "{{ auth()->check() ? 'host-' . auth()->id() : (session('participant_id') ? (string) session('participant_id') : 'p_' . uniqid()) }}";
    </script>

    <!-- 8. Web Audio Synthesizer -->
    @include('game.among-us.partials.audio')

    <!-- 8B. Skeld Wall Colliders Data -->
    @include('game.among-us.partials.walls')

    <!-- 9. 2D Canvas Engine -->
    @include('game.among-us.partials.engine')

    <!-- 10. Boot Application -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
            window.amongUsGame = new AmongUsEngine();
        });
    </script>

    <!-- Host Leaderboard & Controls -->
    @include('game.partials.host-game-controls')
</body>
</html>
