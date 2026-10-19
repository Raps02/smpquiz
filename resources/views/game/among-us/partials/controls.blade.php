<!-- VIRTUAL CONTROLLER LAYER (TOUCH HP & DESKTOP HELPERS) -->
<div id="touchLayer">

    <!-- 1. VIRTUAL ANALOG JOYSTICK (Pojok Kiri Bawah) -->
    <div class="analog-container" id="dpadContainer">
        <div class="analog-base" id="analogBase" aria-label="Analog Joystick Pengendali Karakter">
            <div class="analog-crosshair vertical"></div>
            <div class="analog-crosshair horizontal"></div>
            <div class="analog-knob" id="analogKnob">
                <div class="analog-knob-core"></div>
            </div>
        </div>
    </div>

    <!-- 2. ACTION BUTTONS: USE & EMERGENCY (Pojok Kanan Bawah) -->
    <div class="action-buttons-group">
        
        <!-- Emergency / Report Button -->
        <button type="button" class="btn-emergency-action" id="btnEmergencyAction" title="Laporkan / Buka Emergency Meeting">
            <i data-lucide="triangle-alert" class="w-4 h-4 mb-0.5" aria-hidden="true"></i>
            <span>ALERT</span>
        </button>

        <!-- Main USE / TASK Interaction Button -->
        <button type="button" class="btn-use-task" id="btnUseTask" disabled title="Dekati Meja Konsol untuk Membuka Task">
            <i data-lucide="terminal" class="w-6 h-6 mb-1 transition-transform group-hover:scale-110" aria-hidden="true"></i>
            <span id="btnUseLabel">USE</span>
        </button>

    </div>

    <!-- 3. DESKTOP KEYBOARD HELPER (Hanya tampil di layar laptop/desktop) -->
    <div class="fixed bottom-4 left-1/2 -translate-x-1/2 hidden md:flex items-center gap-4 px-4 py-2 bg-slate-900/80 border border-slate-800 backdrop-blur-md rounded-2xl text-[11px] text-slate-400 font-semibold shadow-lg pointer-events-none">
        <span class="flex items-center gap-1.5">
            <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-slate-200 font-mono font-bold">W A S D</span>
            <span>atau Panah: Jalan</span>
        </span>
        <span class="text-slate-600">&bull;</span>
        <span class="flex items-center gap-1.5">
            <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-yellow-300 font-mono font-bold">SPASI / E</span>
            <span>: Buka Task</span>
        </span>
        <span class="text-slate-600">&bull;</span>
        <span class="flex items-center gap-1.5">
            <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-cyan-300 font-mono font-bold">M</span>
            <span>: Peta Radar</span>
        </span>
    </div>

</div>
