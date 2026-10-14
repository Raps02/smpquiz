<script>
    class PlaygroundAudioEngine {
        constructor() {
            this.ctx = null;
            this.muted = false;
            this.initialized = false;
        }

        init() {
            if (this.initialized) return;
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                this.ctx = new AudioCtx();
                this.initialized = true;
            } catch (e) {
                console.warn('Web Audio API not supported on this browser', e);
            }
        }

        ensureRunning() {
            if (!this.ctx) this.init();
            if (this.ctx && this.ctx.state === 'suspended') {
                this.ctx.resume();
            }
        }

        toggleMute() {
            this.muted = !this.muted;
            const icon = document.getElementById('audioIcon');
            if (icon) {
                icon.className = this.muted ? 'bi bi-volume-mute-fill text-secondary' : 'bi bi-volume-up-fill';
            }
            return this.muted;
        }

        playTone(freq, type = 'sine', duration = 0.15, gainVal = 0.1, rampTo = null) {
            if (this.muted) return;
            this.ensureRunning();
            if (!this.ctx) return;

            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();

            osc.type = type;
            osc.frequency.setValueAtTime(freq, this.ctx.currentTime);
            if (rampTo !== null) {
                osc.frequency.exponentialRampToValueAtTime(Math.max(1, rampTo), this.ctx.currentTime + duration);
            }

            gain.gain.setValueAtTime(gainVal, this.ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, this.ctx.currentTime + duration);

            osc.connect(gain);
            gain.connect(this.ctx.destination);

            osc.start();
            osc.stop(this.ctx.currentTime + duration);
        }

        playJump() {
            if (this.muted) return;
            this.playTone(260, 'triangle', 0.22, 0.14, 580);
        }

        playFootstep() {
            if (this.muted) return;
            this.playTone(160 + Math.random() * 40, 'triangle', 0.06, 0.04, 90);
        }

        playPortalEnter() {
            if (this.muted) return;
            const chords = [523.25, 659.25, 783.99, 1046.50]; // C5, E5, G5, C6
            chords.forEach((freq, idx) => {
                setTimeout(() => {
                    this.playTone(freq, 'sine', 0.28, 0.08);
                }, idx * 60);
            });
        }

        playCorrect() {
            if (this.muted) return;
            const notes = [523.25, 659.25, 783.99, 1046.50, 1318.51];
            notes.forEach((freq, idx) => {
                setTimeout(() => {
                    this.playTone(freq, 'triangle', 0.35, 0.12);
                }, idx * 75);
            });
        }

        playWrong() {
            if (this.muted) return;
            this.playTone(240, 'sawtooth', 0.2, 0.12, 120);
            setTimeout(() => {
                this.playTone(180, 'sawtooth', 0.25, 0.12, 90);
            }, 140);
        }

        playEmote() {
            if (this.muted) return;
            this.playTone(450, 'sine', 0.15, 0.1, 750);
        }

        playVictory() {
            if (this.muted) return;
            const fanfares = [
                { f: 523.25, d: 150 },
                { f: 659.25, d: 150 },
                { f: 783.99, d: 150 },
                { f: 1046.50, d: 450 },
                { f: 880.00, d: 200 },
                { f: 1046.50, d: 600 }
            ];
            let elapsed = 0;
            fanfares.forEach(item => {
                setTimeout(() => {
                    this.playTone(item.f, 'triangle', item.d / 1000, 0.15);
                }, elapsed);
                elapsed += item.d + 30;
            });
        }
    }

    const audioGame = new PlaygroundAudioEngine();

    document.addEventListener('click', () => audioGame.init(), { once: true });
    document.addEventListener('keydown', () => audioGame.init(), { once: true });

    document.getElementById('btnToggleAudio')?.addEventListener('click', () => {
        audioGame.toggleMute();
    });
</script>
