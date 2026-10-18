<!-- 1. TOP STATUS BAR: AMONG US TASK BAR & QUICK ACTIONS -->
<header class="fixed top-0 inset-x-0 z-20 p-2.5 sm:p-4 pointer-events-none">
    <div class="max-w-6xl mx-auto flex flex-col gap-2">
        
        <!-- Main Top Bar: Task Progress & Player Info -->
        <div class="flex items-center justify-between gap-3 bg-slate-900/90 border border-slate-800 backdrop-blur-md px-3.5 py-2.5 rounded-2xl shadow-xl pointer-events-auto">
            
            <!-- Left: Player Profile & Color Indicator -->
            <div class="flex items-center gap-2.5">
                <button type="button" id="btnOpenColorPicker" class="relative group flex items-center gap-2 p-1 bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700 rounded-xl transition-all" title="Ubah Warna Karakter Crewmate">
                    <div id="hudPlayerColorBadge" class="w-7 h-7 rounded-lg bg-red-500 border border-white/40 flex items-center justify-center text-xs shadow-sm">
                        <!-- Mini Visor Icon -->
                        <span class="w-3.5 h-2 bg-cyan-200 rounded-full border border-slate-900/40"></span>
                    </div>
                    <div class="text-left hidden sm:block pr-1">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block leading-none">Crewmate</span>
                        <span id="hudPlayerName" class="text-xs font-black text-white leading-tight truncate max-w-[110px] block">
                            {{ $playerName ?? 'Siswa' }}
                        </span>
                    </div>
                </button>

                <!-- Current Room Location Pill -->
                <div class="hidden md:flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-800/80 border border-slate-700/70 text-slate-300 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span id="hudCurrentRoom" class="uppercase tracking-wider">Kafetaria (Cafeteria)</span>
                </div>
            </div>

            <!-- Center: Among Us Task Bar & Boss Impostor HP -->
            <div class="flex-1 max-w-lg mx-2 sm:mx-4 flex flex-col gap-1.5">
                <div>
                    <div class="flex items-center justify-between text-[10px] sm:text-xs font-black text-slate-200 uppercase tracking-wider mb-1">
                        <span class="flex items-center gap-1.5">
                            <span class="text-emerald-400 font-mono">TOTAL TASKS COMPLETED</span>
                        </span>
                        <span id="taskPercentageText" class="font-mono text-emerald-300 font-black">0%</span>
                    </div>
                    <div class="w-full h-3 sm:h-3.5 rounded-full au-task-bar-track p-0.5 overflow-hidden">
                        <div id="taskProgressBar" class="h-full rounded-full au-task-bar-fill w-0"></div>
                    </div>
                </div>

                <!-- Boss Impostor HP (gamerulesspesifik.md) -->
                <div class="flex items-center gap-2">
                    <div class="flex items-center gap-1 text-[9px] sm:text-[10px] font-black uppercase tracking-wider text-rose-400 shrink-0">
                        <span>👹 BOSS GURU:</span>
                        <span id="hudBossHpText" class="font-mono text-rose-300">100%</span>
                    </div>
                    <div class="flex-1 h-2 bg-slate-950 rounded-full border border-red-900/60 overflow-hidden">
                        <div id="hudBossHpBar" class="h-full bg-gradient-to-r from-red-600 to-rose-500 rounded-full w-full transition-all duration-300"></div>
                    </div>
                </div>
            </div>

            <!-- Right: Action Controls (Mini-Map, Audio, View Mode, Exit) -->
            <div class="flex items-center gap-1.5 sm:gap-2">
                @if(!empty($isHost))
                <!-- Toggle Mode Layar Proyektor (Raid Boss vs Peta) -->
                <button type="button" id="btnToggleProjectorView" class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-900/80 hover:bg-purple-800 border border-purple-600 text-purple-200 text-xs font-bold transition-all shadow-md active:scale-95" title="Beralih Tampilan Proyektor (Raid Boss vs Peta)">
                    <i data-lucide="tv" class="w-4 h-4 text-purple-300"></i>
                    <span id="txtToggleView">Layar Raid</span>
                </button>
                @endif

                <!-- Sisa Waktu Chip -->
                <div class="hidden lg:flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800/80 border border-slate-700 text-xs font-mono font-bold text-amber-300">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-amber-400" aria-hidden="true"></i>
                    <span id="hudTimer">10:00</span>
                </div>

                <!-- Toggle Mini-Map -->
                <button type="button" id="btnToggleMiniMap" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-colors shadow-xs active:scale-95" title="Buka/Tutup Radar Peta Kapal">
                    <i data-lucide="map" class="w-4 h-4 text-cyan-400" aria-hidden="true"></i>
                </button>

                <!-- Audio Toggle -->
                <button type="button" id="btnToggleAudio" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition-colors shadow-xs active:scale-95" title="Nyalakan/Matikan Suara">
                    <span id="audioIconWrapper"><i data-lucide="volume-2" id="iconAudio" class="w-4 h-4 text-emerald-400" aria-hidden="true"></i></span>
                </button>

                <!-- Keluar / Kembali -->
                <a href="{{ isset($room->code) ? url('/dashboard') : route('games.index') }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-slate-800 hover:bg-rose-900/60 border border-slate-700 text-slate-300 hover:text-rose-400 flex items-center justify-center transition-colors shadow-xs active:scale-95" title="Keluar Permainan" onclick="return confirm('Apakah Anda yakin ingin keluar dari game?')">
                    <i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i>
                </a>
            </div>

        </div>

        <!-- Sub-Bar: Emergency Sabotage Alarm Alert (muncul saat darurat) -->
        <div id="sabotageAlertBanner" class="hidden pointer-events-auto bg-gradient-to-r from-red-950 via-rose-900 to-red-950 border-2 border-red-500 rounded-2xl p-2.5 shadow-2xl flex items-center justify-between gap-3 text-white animate-bounce">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full bg-red-500 animate-ping"></span>
                <div>
                    <span class="text-xs font-black uppercase tracking-wider text-red-200 block">
                        🚨 PERINGATAN DARURAT: SABOTASE SISTEM AKTIF!
                    </span>
                    <span class="text-[11px] text-red-300">
                        Selesaikan task darurat untuk menghentikan sirine sebelum oksigen habis!
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <div class="px-3 py-1 bg-black/60 rounded-xl border border-red-400 font-mono font-black text-sm text-red-400" id="sabotageCountdown">
                    45s
                </div>
                <button type="button" id="btnSolveSabotage" class="px-3.5 py-1.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-black uppercase tracking-wider transition-transform active:scale-95 shadow-md">
                    Perbaiki!
                </button>
            </div>
        </div>

    </div>
</header>

<!-- 2. FLOATING LEFT: COLLAPSIBLE TASK LIST (Khas Among Us di pojok kiri atas) -->
<div class="fixed top-20 left-3 sm:left-5 z-20 pointer-events-none">
    <div class="bg-slate-900/90 border border-slate-800 backdrop-blur-md rounded-2xl p-3 shadow-xl max-w-[240px] sm:max-w-xs pointer-events-auto transition-all" id="taskListContainer">
        <div class="flex items-center justify-between pb-1.5 border-b border-slate-800 mb-2">
            <span class="text-[10px] font-black uppercase tracking-wider text-yellow-400 flex items-center gap-1.5">
                <i data-lucide="square-check" class="w-3.5 h-3.5 text-yellow-400"></i>
                Daftar Task (<span id="taskDoneCount">0</span>/<span id="taskTotalCount">5</span>)
            </span>
            <button type="button" id="btnCollapseTasks" class="text-slate-400 hover:text-white text-[10px] font-bold">
                <i data-lucide="chevron-up" id="taskChevronIcon" class="w-3.5 h-3.5"></i>
            </button>
        </div>

        <ul id="hudTaskItemsList" class="space-y-1.5 text-xs text-slate-300 max-h-48 overflow-y-auto pr-1">
            <!-- Render dinamis via JavaScript -->
        </ul>
    </div>
</div>

<!-- 3. FLOATING RADAR MINI-MAP (Pojok kanan atas) -->
<div id="miniMapWrapper" class="fixed top-20 right-3 sm:right-5 z-20 pointer-events-auto transition-transform duration-200">
    <div class="bg-slate-900/90 border border-slate-800 backdrop-blur-md p-2.5 rounded-2xl shadow-2xl relative">
        <div class="flex items-center justify-between pb-1.5 mb-1.5 border-b border-slate-800 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
            <span class="flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-cyan-400"></span>
                Peta Kapal (The Skeld)
            </span>
            <span class="text-[9px] text-yellow-400 font-mono">● = Task</span>
        </div>
        <canvas id="miniMapCanvas" width="180" height="101"></canvas>
    </div>
</div>

<!-- 4. FLOATING PROXIMITY PROMPT (Muncul saat dekat konsol task) -->
<div id="proximityPrompt" class="proximityPrompt hidden">
    <span class="px-1.5 py-0.5 rounded bg-slate-900 text-yellow-400 font-mono text-[10px]">E</span>
    <span id="promptText">BUKA TASK</span>
</div>
