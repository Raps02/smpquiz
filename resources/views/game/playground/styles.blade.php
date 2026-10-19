<style>
    :root {
        --bg-dark: #0f172a;
        --card-bg: rgba(15, 23, 42, 0.88);
        --card-border: rgba(255, 255, 255, 0.15);
        --accent-green: #10b981;
        --accent-blue: #3b82f6;
        --accent-yellow: #f59e0b;
        --accent-pink: #ec4899;
        --accent-purple: #8b5cf6;
        --font-main: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        --font-fun: 'Fredoka', 'Plus Jakarta Sans', cursive, sans-serif;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
        user-select: none;
        -webkit-user-select: none;
    }

    html, body {
        width: 100%;
        height: 100%;
        overflow: hidden;
        background-color: #15803d; /* Warna rumput sekolah */
        font-family: var(--font-main);
        color: #ffffff;
    }

    /* Pixelated Game Canvas */
    #playgroundCanvas {
        display: block;
        width: 100vw;
        height: 100vh;
        image-rendering: pixelated;
        image-rendering: crisp-edges;
        cursor: grab;
    }

    #playgroundCanvas:active {
        cursor: grabbing;
    }

    /* Main HUD Overlay */
    .hud-layer {
        position: fixed;
        inset: 0;
        pointer-events: none;
        z-index: 50;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 16px;
    }

    .hud-interactive {
        pointer-events: auto;
    }

    /* Top Bar HUD */
    .top-hud-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        width: 100%;
    }

    .hud-glass-panel {
        background: var(--card-bg);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        border: 2px solid var(--card-border);
        border-radius: 20px;
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45);
        padding: 10px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
    }

    /* Player Badge */
    .player-profile-badge {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .player-avatar-preview {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        background: linear-gradient(135deg, #3b82f6, #8b5cf6);
        border: 2px solid #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
        cursor: pointer;
        transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .player-avatar-preview:hover {
        transform: scale(1.1) rotate(-4deg);
    }

    .player-info-text .player-name {
        font-family: var(--font-fun);
        font-size: 16px;
        font-weight: 700;
        color: #ffffff;
        letter-spacing: 0.3px;
        line-height: 1.2;
    }

    .player-info-text .room-badge {
        font-size: 11px;
        font-weight: 700;
        color: #94a3b8;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .room-badge .live-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background-color: #22c55e;
        box-shadow: 0 0 8px #22c55e;
        animation: pulseLive 1.5s infinite;
    }

    @keyframes pulseLive {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.8); }
    }

    /* Center Quest Tracker (Pos Progress) */
    .quest-tracker {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .quest-pill-group {
        display: flex;
        align-items: center;
        gap: 6px;
        background: rgba(0, 0, 0, 0.35);
        padding: 6px 10px;
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .pos-step-bubble {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.12);
        color: #cbd5e1;
        font-family: var(--font-fun);
        font-size: 13px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1.5px solid rgba(255, 255, 255, 0.2);
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        cursor: pointer;
    }

    .pos-step-bubble.active {
        background: #3b82f6;
        color: #ffffff;
        border-color: #93c5fd;
        box-shadow: 0 0 12px rgba(59, 130, 246, 0.7);
        transform: scale(1.15);
        animation: bounceBubble 1s infinite alternate;
    }

    .pos-step-bubble.done {
        background: #10b981;
        color: #ffffff;
        border-color: #6ee7b7;
        box-shadow: 0 0 10px rgba(16, 185, 129, 0.5);
    }

    @keyframes bounceBubble {
        0% { transform: translateY(0) scale(1.15); }
        100% { transform: translateY(-3px) scale(1.18); }
    }

    /* Right Action Stats: Score & Minimap Button */
    .stats-hud {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .score-badge-box {
        display: flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, rgba(245, 158, 11, 0.25), rgba(217, 119, 6, 0.35));
        border: 2px solid #fbbf24;
        border-radius: 16px;
        padding: 6px 14px;
        color: #fef08a;
        font-family: var(--font-fun);
        font-size: 18px;
        font-weight: 700;
        box-shadow: 0 4px 14px rgba(245, 158, 11, 0.3);
    }

    .hud-icon-btn {
        width: 42px;
        height: 42px;
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.12);
        border: 1.5px solid rgba(255, 255, 255, 0.25);
        color: #ffffff;
        font-size: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .hud-icon-btn:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: translateY(-2px);
    }

    .hud-icon-btn:active {
        transform: translateY(1px);
    }

    /* Bottom HUD: Hints, Emotes, Minimap */
    .bottom-hud-bar {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        width: 100%;
        gap: 16px;
    }

    /* Controls Bar Helper */
    .controls-hint-bar {
        background: var(--card-bg);
        backdrop-filter: blur(12px);
        border: 1.5px solid var(--card-border);
        border-radius: 16px;
        padding: 8px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 12px;
        font-weight: 600;
        color: #cbd5e1;
    }

    .key-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 6px;
        padding: 2px 7px;
        font-family: monospace;
        font-size: 11px;
        font-weight: 700;
        color: #f8fafc;
        box-shadow: 0 2px 0 rgba(0, 0, 0, 0.3);
    }

    /* Emotes Toolbar */
    .emotes-toolbar {
        display: flex;
        align-items: center;
        gap: 8px;
        background: var(--card-bg);
        backdrop-filter: blur(12px);
        border: 1.5px solid var(--card-border);
        border-radius: 20px;
        padding: 6px 12px;
    }

    .emote-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        font-size: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.15s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .emote-btn:hover {
        transform: scale(1.25) translateY(-4px);
        background: rgba(255, 255, 255, 0.2);
    }

    /* Minimap Radar Box */
    .minimap-radar-box {
        position: relative;
        width: 140px;
        height: 105px;
        border-radius: 16px;
        border: 2px solid var(--card-border);
        background: rgba(15, 23, 42, 0.9);
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
    }

    #minimapCanvas {
        display: block;
        width: 100%;
        height: 100%;
        image-rendering: pixelated;
    }

    .minimap-label {
        position: absolute;
        top: 4px;
        left: 8px;
        font-size: 10px;
        font-weight: 800;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Interactive Proximity Prompt (Floating above player or station) */
    .proximity-prompt {
        position: fixed;
        left: 50%;
        bottom: 120px;
        transform: translateX(-50%) translateY(20px);
        background: linear-gradient(135deg, #10b981, #059669);
        color: #ffffff;
        padding: 10px 22px;
        border-radius: 20px;
        border: 2px solid #a7f3d0;
        font-family: var(--font-fun);
        font-size: 15px;
        font-weight: 700;
        box-shadow: 0 10px 30px rgba(16, 185, 129, 0.5);
        display: flex;
        align-items: center;
        gap: 10px;
        opacity: 0;
        pointer-events: none;
        transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        z-index: 60;
    }

    .proximity-prompt.show {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
        pointer-events: auto;
    }

    /* Touch Controls for Mobile/Tablet */
    .touch-controls-layer {
        position: fixed;
        inset: 0;
        pointer-events: none;
        z-index: 55;
        display: none; /* Shown via JS on touch devices */
        -webkit-touch-callout: none !important;
        -webkit-user-select: none !important;
        user-select: none !important;
    }

    .touch-joystick-base {
        position: absolute;
        bottom: 30px;
        left: 30px;
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
        border: 2px solid rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(8px);
        pointer-events: auto;
        touch-action: none;
        -webkit-touch-callout: none !important;
        -webkit-user-select: none !important;
        user-select: none !important;
    }

    .touch-joystick-knob {
        position: absolute;
        top: 35px;
        left: 35px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #3b82f6;
        border: 2px solid #ffffff;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        pointer-events: none;
        touch-action: none;
    }

    .touch-action-buttons {
        position: absolute;
        bottom: 30px;
        right: 30px;
        display: flex;
        flex-direction: column;
        gap: 14px;
        pointer-events: auto;
        -webkit-touch-callout: none !important;
        -webkit-user-select: none !important;
        user-select: none !important;
    }

    .touch-btn {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: rgba(15, 23, 42, 0.85);
        border: 2px solid rgba(255, 255, 255, 0.4);
        backdrop-filter: blur(8px);
        color: white;
        font-size: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
        cursor: pointer;
        touch-action: none;
        -webkit-touch-callout: none !important;
        -webkit-user-select: none !important;
        user-select: none !important;
    }

    .touch-btn:active {
        transform: scale(0.92);
        background: rgba(59, 130, 246, 0.9);
    }

    /* Modal Backdrop */
    .playground-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.75);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.25s ease;
    }

    .playground-modal-backdrop.active {
        opacity: 1;
        pointer-events: auto;
    }

    .playground-modal-box {
        background: #1e293b;
        border: 3px solid rgba(255, 255, 255, 0.2);
        border-radius: 28px;
        width: 100%;
        max-width: 640px;
        box-shadow: 0 25px 60px rgba(0, 0, 0, 0.6);
        padding: 30px;
        position: relative;
        transform: scale(0.9) translateY(20px);
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        color: #ffffff;
    }

    .playground-modal-backdrop.active .playground-modal-box {
        transform: scale(1) translateY(0);
    }

    /* Quiz Modal Elements */
    .quiz-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 20px;
    }

    .quiz-badge-station {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        border: 1.5px solid #60a5fa;
        border-radius: 14px;
        padding: 6px 16px;
        font-family: var(--font-fun);
        font-size: 15px;
        font-weight: 700;
    }

    .quiz-timer-bar-wrap {
        width: 100%;
        height: 8px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 22px;
    }

    .quiz-timer-bar-fill {
        height: 100%;
        width: 100%;
        background: linear-gradient(90deg, #10b981, #f59e0b, #ef4444);
        border-radius: 10px;
        transition: width 0.1s linear;
    }

    .quiz-question-text {
        font-size: 18px;
        font-weight: 700;
        line-height: 1.5;
        color: #f8fafc;
        margin-bottom: 24px;
        background: rgba(0, 0, 0, 0.25);
        padding: 18px 22px;
        border-radius: 18px;
        border-left: 5px solid #3b82f6;
    }

    .quiz-options-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }

    @media (max-width: 600px) {
        .quiz-options-grid {
            grid-template-columns: 1fr;
        }
    }

    .quiz-option-btn {
        background: rgba(255, 255, 255, 0.08);
        border: 2px solid rgba(255, 255, 255, 0.15);
        border-radius: 16px;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        gap: 12px;
        color: #ffffff;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.18s ease;
        text-align: left;
    }

    .quiz-option-btn:hover {
        background: rgba(255, 255, 255, 0.18);
        border-color: rgba(255, 255, 255, 0.35);
        transform: translateY(-2px);
    }

    .quiz-option-btn .option-tag {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.15);
        font-family: var(--font-fun);
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .quiz-option-btn.correct {
        background: linear-gradient(135deg, #059669, #10b981) !important;
        border-color: #6ee7b7 !important;
        transform: scale(1.02);
        box-shadow: 0 0 20px rgba(16, 185, 129, 0.6);
    }

    .quiz-option-btn.wrong {
        background: linear-gradient(135deg, #dc2626, #ef4444) !important;
        border-color: #fca5a5 !important;
        animation: shakeWrong 0.4s ease;
    }

    @keyframes shakeWrong {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-8px); }
        75% { transform: translateX(8px); }
    }

    .quiz-feedback-box {
        padding: 14px 18px;
        border-radius: 16px;
        font-weight: 700;
        font-size: 14px;
        display: none;
        align-items: center;
        gap: 10px;
        animation: fadeIn 0.3s ease;
    }

    .quiz-feedback-box.correct {
        display: flex;
        background: rgba(16, 185, 129, 0.2);
        border: 1.5px solid #10b981;
        color: #6ee7b7;
    }

    .quiz-feedback-box.wrong {
        display: flex;
        background: rgba(239, 68, 68, 0.2);
        border: 1.5px solid #ef4444;
        color: #fca5a5;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* Victory Modal Elements */
    .victory-content {
        text-align: center;
    }

    .victory-trophy {
        font-size: 72px;
        animation: trophyPop 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
        display: inline-block;
        margin-bottom: 12px;
    }

    @keyframes trophyPop {
        0% { transform: scale(0) rotate(-20deg); }
        80% { transform: scale(1.2) rotate(10deg); }
        100% { transform: scale(1) rotate(0deg); }
    }

    .victory-title {
        font-family: var(--font-fun);
        font-size: 28px;
        font-weight: 800;
        color: #fef08a;
        margin-bottom: 8px;
    }

    .victory-stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin: 24px 0;
    }

    .victory-stat-card {
        background: rgba(255, 255, 255, 0.08);
        border: 1.5px solid rgba(255, 255, 255, 0.15);
        border-radius: 18px;
        padding: 14px;
    }

    .victory-stat-val {
        font-family: var(--font-fun);
        font-size: 24px;
        font-weight: 800;
        color: #38bdf8;
    }

    .victory-stat-lbl {
        font-size: 11px;
        font-weight: 700;
        color: #94a3b8;
        text-transform: uppercase;
        margin-top: 4px;
    }

    .btn-playground-primary {
        background: linear-gradient(135deg, #10b981, #059669);
        color: #ffffff;
        border: none;
        border-radius: 16px;
        padding: 12px 28px;
        font-family: var(--font-fun);
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .btn-playground-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(16, 185, 129, 0.6);
        color: #ffffff;
    }

    /* Avatar Palette Modal Elements */
    .avatar-colors-palette {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin: 20px 0;
    }

    .palette-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .color-swatches {
        display: flex;
        gap: 10px;
    }

    .swatch-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 2px solid rgba(255, 255, 255, 0.4);
        cursor: pointer;
        transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .swatch-btn.selected {
        border-color: #ffffff;
        box-shadow: 0 0 12px #ffffff;
        transform: scale(1.15);
    }

    /* Character Selection Cards */
    .char-select-card {
        background: rgba(255, 255, 255, 0.08);
        border: 2.5px solid rgba(255, 255, 255, 0.15);
        border-radius: 16px;
        padding: 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        color: #ffffff;
    }

    .char-select-card:hover {
        background: rgba(255, 255, 255, 0.18);
        transform: translateY(-3px);
    }

    .char-select-card.active {
        background: rgba(59, 130, 246, 0.35);
        border-color: #60a5fa;
        box-shadow: 0 0 18px rgba(59, 130, 246, 0.65);
        transform: scale(1.05);
    }

    .char-select-card .char-name {
        font-size: 11px;
        font-weight: 700;
        color: #e2e8f0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
</style>
