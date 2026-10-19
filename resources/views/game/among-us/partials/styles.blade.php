<style>
:root {
    --au-bg: #070b19;
    --au-space: #0b132b;
    --au-panel: rgba(15, 23, 42, 0.92);
    --au-panel-border: rgba(255, 255, 255, 0.14);
    --au-green: #10b981;
    --au-green-glow: rgba(16, 185, 129, 0.45);
    --au-red: #ef4444;
    --au-yellow: #f59e0b;
    --au-cyan: #38bdf8;
    --au-ink: #f8fafc;
    --au-muted: #94a3b8;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    -webkit-tap-highlight-color: transparent;
}

html, body {
    width: 100%;
    height: 100%;
    overflow: hidden;
    background-color: var(--au-bg);
    color: var(--au-ink);
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    user-select: none;
    -webkit-user-select: none;
}

canvas#gameCanvas {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    display: block;
    image-rendering: -webkit-optimize-contrast;
    image-rendering: crisp-edges;
    z-index: 1;
}

/* Vignette overlay */
.vignette-overlay {
    position: fixed;
    inset: 0;
    pointer-events: none;
    background: radial-gradient(circle at center, transparent 40%, rgba(3, 7, 18, 0.82) 100%);
    z-index: 2;
}

/* Sabotage Red Alert Flashing */
.sabotage-overlay {
    position: fixed;
    inset: 0;
    pointer-events: none;
    background: radial-gradient(circle at center, rgba(239, 68, 68, 0.15) 0%, rgba(185, 28, 28, 0.45) 100%);
    z-index: 3;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.sabotage-overlay.active {
    opacity: 1;
    animation: sabotagePulse 1s infinite alternate ease-in-out;
}
@keyframes sabotagePulse {
    0% { opacity: 0.3; }
    100% { opacity: 0.85; }
}

/* Glassmorphism Panel */
.au-glass {
    background: var(--au-panel);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border: 1px solid var(--au-panel-border);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
}

/* Progress Bar Among Us */
.au-task-bar-track {
    background: #030712;
    border: 2px solid #334155;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.8);
}
.au-task-bar-fill {
    background: linear-gradient(90deg, #059669 0%, #10b981 70%, #34d399 100%);
    box-shadow: 0 0 16px var(--au-green-glow);
    transition: width 0.45s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Touch Control Layer */
#touchLayer {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 10;
    -webkit-touch-callout: none !important;
    -webkit-user-select: none !important;
    user-select: none !important;
}
#touchLayer > * {
    pointer-events: auto;
    -webkit-touch-callout: none !important;
    -webkit-user-select: none !important;
    user-select: none !important;
}

/* Analog Joystick Controller (Anti-Salin & Smooth Touch) */
.analog-container {
    position: absolute;
    left: 20px;
    bottom: 24px;
    width: 140px;
    height: 140px;
    touch-action: none;
    -webkit-touch-callout: none !important;
    -webkit-user-select: none !important;
    user-select: none !important;
    z-index: 25;
}

.analog-base {
    position: relative;
    width: 140px;
    height: 140px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(15, 23, 42, 0.72) 0%, rgba(15, 23, 42, 0.92) 100%);
    border: 2px solid rgba(56, 189, 248, 0.35);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45), inset 0 0 16px rgba(56, 189, 248, 0.12);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    justify-content: center;
    touch-action: none;
    -webkit-touch-callout: none !important;
    -webkit-user-select: none !important;
    user-select: none !important;
    cursor: pointer;
}

.analog-base.active {
    border-color: rgba(56, 189, 248, 0.75);
    box-shadow: 0 8px 28px rgba(0, 0, 0, 0.5), inset 0 0 20px rgba(56, 189, 248, 0.25);
}

.analog-crosshair {
    position: absolute;
    background: rgba(255, 255, 255, 0.12);
    pointer-events: none;
}

.analog-crosshair.vertical {
    width: 2px;
    height: 48px;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
}

.analog-crosshair.horizontal {
    width: 48px;
    height: 2px;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
}

.analog-knob {
    position: absolute;
    width: 58px;
    height: 58px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    border: 2px solid rgba(255, 255, 255, 0.9);
    box-shadow: 0 6px 14px rgba(0, 0, 0, 0.4), inset 0 2px 4px rgba(255, 255, 255, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    will-change: transform;
    transition: transform 0.04s ease-out;
}

.analog-knob.returning {
    transition: transform 0.18s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.analog-knob-core {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.75);
    box-shadow: 0 0 8px rgba(255, 255, 255, 0.8);
}

/* Action Buttons (USE & EMERGENCY) */
.action-buttons-group {
    position: absolute;
    right: 20px;
    bottom: 24px;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 12px;
    touch-action: none;
}

.btn-use-task {
    width: 82px;
    height: 82px;
    border-radius: 26px;
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    border: 3px solid rgba(255, 255, 255, 0.2);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 0.75rem;
    letter-spacing: 0.05em;
    color: #94a3b8;
    transition: all 0.15s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.4);
    touch-action: none;
    -webkit-touch-callout: none !important;
    -webkit-user-select: none !important;
    user-select: none !important;
    cursor: not-allowed;
    opacity: 0.6;
}
.btn-use-task.available {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    border-color: #fde68a;
    color: #0f172a;
    box-shadow: 0 0 24px rgba(245, 158, 11, 0.6);
    cursor: pointer;
    opacity: 1;
    transform: scale(1.04);
    animation: btnGlowPulse 1.2s infinite alternate ease-in-out;
}
.btn-use-task:active:not(:disabled) {
    transform: scale(0.92);
}
@keyframes btnGlowPulse {
    0% { box-shadow: 0 0 14px rgba(245, 158, 11, 0.4); }
    100% { box-shadow: 0 0 30px rgba(245, 158, 11, 0.85); }
}

.btn-emergency-action {
    width: 58px;
    height: 58px;
    border-radius: 20px;
    background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
    border: 2px solid #fecaca;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.65rem;
    color: #fff;
    box-shadow: 0 4px 14px rgba(239, 68, 68, 0.4);
    cursor: pointer;
    touch-action: none;
    -webkit-touch-callout: none !important;
    -webkit-user-select: none !important;
    user-select: none !important;
    transition: transform 0.1s ease;
}
.btn-emergency-action:active {
    transform: scale(0.92);
}

/* Task Modal Frame */
.au-modal-terminal {
    background: #0f172a;
    border: 3px solid #334155;
    border-radius: 28px;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.8), inset 0 2px 4px rgba(255, 255, 255, 0.1);
    position: relative;
}
.au-modal-header {
    background: linear-gradient(90deg, #1e293b 0%, #0f172a 100%);
    border-bottom: 2px solid #334155;
}

/* Answer option buttons */
.au-option-btn {
    background: #1e293b;
    border: 2px solid #334155;
    transition: all 0.12s ease;
}
.au-option-btn:hover:not(:disabled) {
    border-color: #38bdf8;
    background: #25334c;
    transform: translateY(-1px);
}
.au-option-btn:active:not(:disabled) {
    transform: scale(0.98);
}
.au-option-btn.correct {
    background: #064e3b !important;
    border-color: #10b981 !important;
    color: #d1fae5 !important;
}
.au-option-btn.wrong {
    background: #7f1d1d !important;
    border-color: #ef4444 !important;
    color: #fee2e2 !important;
}

/* Prompt bubble over interactive consoles */
.proximity-prompt {
    position: fixed;
    transform: translate(-50%, -100%);
    background: #f59e0b;
    color: #0f172a;
    font-weight: 900;
    font-size: 0.78rem;
    padding: 5px 12px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.4);
    pointer-events: none;
    z-index: 8;
    display: flex;
    align-items: center;
    gap: 6px;
    animation: promptBob 1s infinite alternate ease-in-out;
}
@keyframes promptBob {
    0% { transform: translate(-50%, -100%); }
    100% { transform: translate(-50%, -115%); }
}

/* Mini-Map Radar */
#miniMapCanvas {
    background: #0b132b;
    border-radius: 14px;
    border: 2px solid rgba(255, 255, 255, 0.14);
    display: block;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
}

/* Boss Hit Shake & Attack Effects (gamerulesspesifik.md) */
@keyframes bossHitShake {
    0%, 100% { transform: translateX(0) scale(1); filter: drop-shadow(0 15px 30px rgba(239, 68, 68, 0.4)); }
    20% { transform: translateX(-14px) rotate(-4deg) scale(0.96); filter: brightness(1.8) drop-shadow(0 0 40px #ef4444); }
    40% { transform: translateX(12px) rotate(4deg) scale(1.04); }
    60% { transform: translateX(-8px) scale(0.98); }
    80% { transform: translateX(6px) scale(1.02); }
}
.boss-hit-shake {
    animation: bossHitShake 0.45s cubic-bezier(0.36, 0.07, 0.19, 0.97);
}

@keyframes attackLunge {
    0% { transform: translateX(0) scale(1); opacity: 1; }
    50% { transform: translateX(200px) scale(1.25); opacity: 1; }
    100% { transform: translateX(0) scale(1); opacity: 1; }
}
.attack-lunge {
    animation: attackLunge 0.6s ease-in-out;
}
</style>

