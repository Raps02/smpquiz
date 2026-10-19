<!-- HUD Layer Overlay -->
<div class="hud-layer">
    <!-- Top Bar -->
    <div class="top-hud-bar">
        <!-- Player Info -->
        <div class="hud-glass-panel hud-interactive player-profile-badge">
            <div class="player-avatar-preview" id="btnOpenAvatarModal" title="Ganti Penampilan Avatar">
                <img id="playerAvatarPreviewImg" src="{{ asset('asset-taman-kuis/3x/ui/ikon_pemain.png') }}" width="28" height="28" style="image-rendering:pixelated;">
            </div>
            <div class="player-info-text">
                <div class="player-name">{{ $playerName }}</div>
                <div class="room-badge">
                    <span class="live-dot"></span>
                    <span>{{ $room->code }} &bull; {{ $room->title }}</span>
                </div>
            </div>
        </div>

        <!-- Center Quest Progress -->
        <div class="hud-glass-panel hud-interactive quest-tracker">
            <span style="font-size: 13px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px;">
                Pos Kuis
            </span>
            <div class="quest-pill-group" id="questPillsContainer">
                @foreach($questions as $index => $q)
                    <div class="pos-step-bubble {{ $index === 0 ? 'active' : '' }}" 
                         id="quest-pill-{{ $index }}" 
                         data-index="{{ $index }}"
                         title="Pos #{{ $index + 1 }}: Klik untuk lihat petunjuk">
                        {{ $index + 1 }}
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Right Stats & Actions -->
        <div class="hud-glass-panel hud-interactive stats-hud">
            <div class="score-badge-box">
                <img src="{{ asset('asset-taman-kuis/3x/ui/ikon_bintang.png') }}" width="22" height="22" style="image-rendering:pixelated;">
                <span id="scoreDisplay">0</span>
            </div>
            <button class="hud-icon-btn" id="btnToggleAudio" title="Suara Nyala/Mati">
                <i class="bi bi-volume-up-fill" id="audioIcon"></i>
            </button>
            <button class="hud-icon-btn" id="btnToggleFullscreen" title="Layar Penuh">
                <i class="bi bi-arrows-fullscreen"></i>
            </button>
            <a href="{{ Auth::check() ? route('games.index') : url('/') }}" class="hud-icon-btn text-danger" title="{{ Auth::check() ? 'Kembali ke Katalog Game' : 'Keluar ke Beranda' }}" onclick="return confirm('Apakah kamu yakin ingin keluar dari permainan?');">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- Bottom Bar -->
    <div class="bottom-hud-bar">
        <!-- Left Keyboard Hint Bar -->
        <div class="controls-hint-bar hud-interactive d-none d-md-flex">
            <span><span class="key-badge">W</span> <span class="key-badge">A</span> <span class="key-badge">S</span> <span class="key-badge">D</span> Jalan</span>
            <span><span class="key-badge">SPACE</span> Lompat</span>
            <span><span class="key-badge">SHIFT</span> Sprint</span>
            <span><span class="key-badge">E</span> Masuk Pos</span>
            <span><span class="key-badge">1-4</span> Emote</span>
        </div>

        <!-- Center Emotes Toolbar -->
        <div class="emotes-toolbar hud-interactive">
            <button class="emote-btn" onclick="triggerPlayerEmote('senyum')" title="Senyum (1)">
                <img src="{{ asset('asset-taman-kuis/3x/ui/ikon_senyum.png') }}" width="24" height="24" style="image-rendering:pixelated;">
            </button>
            <button class="emote-btn" onclick="triggerPlayerEmote('ide')" title="Ide / Paham (2)">
                <img src="{{ asset('asset-taman-kuis/3x/ui/ikon_ide.png') }}" width="24" height="24" style="image-rendering:pixelated;">
            </button>
            <button class="emote-btn" onclick="triggerPlayerEmote('bintang')" title="Bintang (3)">
                <img src="{{ asset('asset-taman-kuis/3x/ui/ikon_bintang.png') }}" width="24" height="24" style="image-rendering:pixelated;">
            </button>
            <button class="emote-btn" onclick="triggerPlayerEmote('pesta')" title="Selebrasi (4)">
                <img src="{{ asset('asset-taman-kuis/3x/ui/ikon_pesta.png') }}" width="24" height="24" style="image-rendering:pixelated;">
            </button>
            <button class="emote-btn" onclick="triggerPlayerEmote('hati')" title="Suka (5)">
                <img src="{{ asset('asset-taman-kuis/3x/ui/ikon_hati.png') }}" width="24" height="24" style="image-rendering:pixelated;">
            </button>
        </div>

        <!-- Right Minimap Radar -->
        <div class="minimap-radar-box hud-interactive">
            <span class="minimap-label">Peta Taman</span>
            <canvas id="minimapCanvas" width="140" height="105"></canvas>
        </div>
    </div>
</div>

<!-- Floating Proximity Prompt -->
<div class="proximity-prompt" id="proximityPrompt">
    <i class="bi bi-patch-question-fill fs-5"></i>
    <span id="proximityText">Tekan [E] atau Ketuk untuk Masuk Pos Kuis #1</span>
</div>

<!-- Touch Controls Layer (for Mobile / Tablets) -->
<div class="touch-controls-layer" id="touchControlsLayer">
    <div class="touch-joystick-base" id="touchJoystickBase">
        <div class="touch-joystick-knob" id="touchJoystickKnob"></div>
    </div>
    <div class="touch-action-buttons">
        <button class="touch-btn" id="touchBtnInteract" title="Interaksi">
            <i class="bi bi-chat-dots-fill"></i>
        </button>
        <button class="touch-btn" id="touchBtnJump" title="Lompat">
            <i class="bi bi-arrow-up-circle-fill"></i>
        </button>
    </div>
</div>
