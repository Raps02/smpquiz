<script>
    const escGameText = (text) => String(text ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    /**
     * ZEP Quiz Metaverse Playground Engine (Enhanced Pixel Art Edition)
     * Utilizes handcrafted 3x Pixel Art tiles, character spritesheets, and interactive props
     */
    class PlaygroundEngine {
        constructor() {
            this.canvas = document.getElementById('playgroundCanvas');
            this.ctx = this.canvas.getContext('2d');
            this.minimapCanvas = document.getElementById('minimapCanvas');
            this.minimapCtx = this.minimapCanvas.getContext('2d');

            // Grid & World Dimensions (44 cols x 32 rows, 48px tile size = 2112 x 1536 px)
            this.tileSize = 48;
            this.cols = 44;
            this.rows = 32;
            this.worldWidth = this.cols * this.tileSize;
            this.worldHeight = this.rows * this.tileSize;

            // Camera
            this.camera = { x: 0, y: 0 };

            // Theme
            this.theme = (typeof THEME_MODE !== 'undefined' && THEME_MODE) ? THEME_MODE : 'taman_bermain';

            const defaultChar = (this.theme === 'taman_pantai') 
                ? 'santai_putra_1' 
                : ((this.theme === 'taman_sekolah') ? 'olahraga_putra' : 'siswa_putra_1');

            // Player State
            this.player = {
                x: 1056,
                y: 840,
                z: 0,
                vz: 0,
                speed: 3.4,
                sprintMultiplier: 1.6,
                isSprinting: false,
                isJumping: false,
                dir: 'down', // 'down', 'left', 'right', 'up'
                animFrame: 0,
                isMoving: false,
                name: CURRENT_PLAYER_NAME || 'Murid',
                character: defaultChar,
                emote: null,
                emoteTimer: 0,
                score: 0,
                solvedStations: new Set(),
                streak: 0,
                attemptsCount: 0,
                correctCount: 0
            };

            // Input handling
            this.keys = {};
            this.touchInput = { x: 0, y: 0, active: false };

            // Image Asset Cache
            this.assets = {};
            this.assetsLoaded = false;

            // World entities
            this.groundTiles = [];
            this.trackTiles = [];
            this.props = [];
            this.stations = [];
            this.classmates = [];
            this.particles = [];

            // Interactive state
            this.currentNearbyStation = null;
            this.activeQuizStation = null;
            this.quizTimerInterval = null;
            this.gameFinished = false;
            this.roomStatusTimer = null;

            // Animation timing
            this.lastTime = performance.now();
            this.animTick = 0;
            this.running = true;

            this.init();
        }

        async init() {
            this.resize();
            window.addEventListener('resize', () => this.resize());

            this.setupControls();
            this.setupTouchControls();
            this.setupUIHandlers();

            // Preload pixel art asset pack
            await this.preloadAssets();

            // Build map world
            this.buildWorld();
            this.setupStations();
            this.setupClassmates();
            this.initRealtimeWebSocket();

            // Mulai polling status room untuk deteksi ketika guru mengakhiri game
            this.startRoomStatusPolling();

            // Start game loop
            requestAnimationFrame((time) => this.loop(time));
        }

        resize() {
            this.canvas.width = window.innerWidth;
            this.canvas.height = window.innerHeight;
            this.ctx.imageSmoothingEnabled = false; // Crisp pixel art
        }

        /* ---------------- ASSET PRELOADER ---------------- */
        async preloadAssets() {
            let themeAssets = [];
            if (this.theme === 'taman_pantai') {
                themeAssets = [
                    // Tiles Pantai
                    'tiles/pasir_1.png', 'tiles/pasir_2.png', 'tiles/pasir_3.png',
                    'tiles/pasir_basah.png', 'tiles/pasir_kerang.png', 'tiles/pasir_jejak_kaki.png',
                    'tiles/laut_1.png', 'tiles/laut_2.png', 'tiles/laut_dalam_1.png', 'tiles/laut_dalam_2.png',
                    'tiles/dermaga_horizontal.png', 'tiles/dermaga_vertikal.png',

                    // Props Pantai
                    'props/pohon_kelapa.png', 'props/pohon_kelapa_miring.png',
                    'props/payung_pantai_merah.png', 'props/payung_pantai_biru.png',
                    'props/kursi_pantai.png', 'props/kursi_pantai_oranye.png',
                    'props/handuk_kuning.png', 'props/handuk_pink.png',
                    'props/istana_pasir.png', 'props/bola_pantai.png', 'props/bintang_laut.png',
                    'props/kerang.png', 'props/batu_karang.png', 'props/perahu.png',
                    'props/pelampung.png', 'props/menara_penjaga_pantai.png',
                    'props/papan_selancar.png', 'props/papan_selancar_merah.png',
                    'props/ember_sekop.png', 'props/peti_harta.png', 'props/peti_harta_terbuka.png',
                    'props/kios_es_kelapa.png', 'props/kepiting_1.png', 'props/kepiting_2.png',
                    'props/api_unggun_1.png', 'props/api_unggun_2.png',

                    // Karakter Pantai (santai & alias pantai)
                    'karakter/santai_putra_1.png', 'karakter/santai_putra_2.png',
                    'karakter/santai_putri_1.png', 'karakter/santai_putri_hijab.png',
                    'karakter/pantai_putra_1.png', 'karakter/pantai_putra_2.png',
                    'karakter/pantai_putri.png', 'karakter/pantai_putri_hijab.png',
                    'karakter/bayangan.png'
                ];
            } else if (this.theme === 'taman_sekolah') {
                themeAssets = [
                    // Tiles Sekolah
                    'tiles/keramik.png', 'tiles/lantai_kayu.png', 'tiles/paving_conblock.png',
                    'tiles/lapangan.png', 'tiles/lapangan_garis_h.png', 'tiles/lapangan_garis_v.png',
                    'tiles/lapangan_garis_silang.png', 'tiles/lapangan_garis_sudut_ne.png',
                    'tiles/lapangan_garis_sudut_nw.png', 'tiles/lapangan_garis_sudut_se.png',
                    'tiles/lapangan_garis_sudut_sw.png', 'tiles/atap_genteng.png',
                    'tiles/dinding_kelas.png', 'tiles/dinding_jendela.png', 'tiles/pintu_kelas.png',

                    // Props Sekolah
                    'props/tiang_bendera_1.png', 'props/tiang_bendera_2.png',
                    'props/papan_tulis.png', 'props/meja_kursi_siswa.png', 'props/rak_buku.png',
                    'props/pot_tanaman.png', 'props/ring_basket.png', 'props/sepeda.png',
                    'props/mading.png', 'props/gerobak_kantin.png', 'props/tempat_sampah_3_jenis.png',
                    'props/loker.png', 'props/bola_basket.png', 'props/bola_sepak.png',

                    // Karakter Sekolah
                    'karakter/olahraga_putra.png', 'karakter/olahraga_putri.png',
                    'karakter/pramuka_putra.png', 'karakter/pramuka_putri_hijab.png',
                    'karakter/bayangan.png'
                ];
            } else {
                themeAssets = [
                    // Tiles Taman
                    'tiles/rumput_1.png', 'tiles/rumput_2.png', 'tiles/rumput_3.png', 'tiles/rumput_4.png',
                    'tiles/rumput_bunga.png', 'tiles/rumput_tinggi.png',
                    'tiles/paving_batu.png', 'tiles/pasir.png',
                    'tiles/lintasan/lurus_horizontal.png', 'tiles/lintasan/lurus_vertikal.png',
                    'tiles/lintasan/belokan_pusat_nw.png', 'tiles/lintasan/belokan_pusat_ne.png',
                    'tiles/lintasan/belokan_pusat_sw.png', 'tiles/lintasan/belokan_pusat_se.png',
                    'tiles/lintasan/garis_finish.png',
                    'tiles/jalan_tanah/nw.png', 'tiles/jalan_tanah/ne.png', 'tiles/jalan_tanah/sw.png', 'tiles/jalan_tanah/se.png',
                    'tiles/jalan_tanah/n.png', 'tiles/jalan_tanah/s.png', 'tiles/jalan_tanah/w.png', 'tiles/jalan_tanah/e.png', 'tiles/jalan_tanah/c.png',

                    // Props Taman
                    'props/pohon_besar.png', 'props/pohon_besar_musim_gugur.png',
                    'props/pohon_bulat.png', 'props/pohon_cemara.png',
                    'props/semak.png', 'props/semak_bunga.png', 'props/petak_bunga.png',
                    'props/batu_kecil.png', 'props/batu_besar.png', 'props/tunggul.png',
                    'props/bangku_horizontal.png', 'props/bangku_vertikal.png',
                    'props/lampu_taman.png', 'props/lampu_taman_nyala.png',
                    'props/tempat_sampah.png', 'props/papan_kayu.png',
                    'props/ayunan.png', 'props/perosotan.png',
                    'props/air_mancur_1.png', 'props/air_mancur_2.png',
                    'props/kolam.png', 'props/meja_piknik.png',
                    'props/bendera_1.png', 'props/bendera_2.png',

                    // Karakter Taman
                    'karakter/siswa_putra_1.png', 'karakter/siswa_putra_2.png',
                    'karakter/siswa_putra_3.png', 'karakter/siswa_putra_4.png',
                    'karakter/siswa_putri_1.png', 'karakter/siswa_putri_2.png',
                    'karakter/siswa_putri_hijab_1.png', 'karakter/siswa_putri_hijab_2.png',
                    'karakter/bayangan.png'
                ];
            }

            // Shared Pos Kuis, Items, Emotes, UI
            const sharedAssets = [
                'pos_kuis/pos_idle.png', 'pos_kuis/penanda_lantai_idle.png',
                'pos_kuis/pos_active.png', 'pos_kuis/penanda_lantai_active.png',
                'pos_kuis/pos_done.png', 'pos_kuis/penanda_lantai_done.png',
                'pos_kuis/pos_locked.png', 'pos_kuis/penanda_lantai_locked.png',

                'item/bintang_1.png', 'item/bintang_2.png', 'item/bintang_3.png', 'item/bintang_4.png',
                'emote/emote_senyum.png', 'emote/emote_ide.png', 'emote/emote_bintang.png',
                'emote/emote_pesta.png', 'emote/emote_hati.png', 'emote/emote_tanya.png',
                'emote/emote_seru.png', 'emote/emote_keringat.png',
                'ui/ikon_bintang.png', 'ui/ikon_piala.png', 'ui/ikon_pemain.png'
            ];

            const assetList = [...themeAssets, ...sharedAssets];

            const promises = assetList.map(path => {
                return new Promise((resolve) => {
                    const img = new Image();
                    const isCommonAsset = path.startsWith('item/') || path.startsWith('emote/') || path.startsWith('ui/');
                    const basePath = (isCommonAsset && typeof COMMON_ASSET_BASE !== 'undefined') ? COMMON_ASSET_BASE : ASSET_BASE;
                    img.src = `${basePath}/${path}`;
                    img.onload = () => {
                        this.assets[path] = img;
                        resolve();
                    };
                    img.onerror = () => {
                        // Fallback to alternate folder if asset fails to load
                        const fallbackBase = (basePath === ASSET_BASE && typeof COMMON_ASSET_BASE !== 'undefined') ? COMMON_ASSET_BASE : ASSET_BASE;
                        if (fallbackBase !== basePath) {
                            const fallbackImg = new Image();
                            fallbackImg.src = `${fallbackBase}/${path}`;
                            fallbackImg.onload = () => {
                                this.assets[path] = fallbackImg;
                                resolve();
                            };
                            fallbackImg.onerror = () => resolve();
                        } else {
                            resolve();
                        }
                    };
                });
            });

            await Promise.all(promises);
            this.assetsLoaded = true;
        }

        getAsset(path) {
            return this.assets[path] || null;
        }

        /* ---------------- CONTROLS & INPUT ---------------- */
        setupControls() {
            window.addEventListener('keydown', (e) => {
                this.keys[e.key.toLowerCase()] = true;
                this.keys[e.code] = true;

                // Jump
                if (e.code === 'Space' && !this.player.isJumping) {
                    this.jump();
                    e.preventDefault();
                }

                // Interact (E or Enter)
                if ((e.key.toLowerCase() === 'e' || e.key === 'Enter') && this.currentNearbyStation) {
                    this.openStationQuiz(this.currentNearbyStation);
                    e.preventDefault();
                }

                // Emotes (1-5)
                if (e.key === '1') this.triggerEmote('senyum');
                if (e.key === '2') this.triggerEmote('ide');
                if (e.key === '3') this.triggerEmote('bintang');
                if (e.key === '4') this.triggerEmote('pesta');
                if (e.key === '5') this.triggerEmote('hati');
            });

            window.addEventListener('keyup', (e) => {
                this.keys[e.key.toLowerCase()] = false;
                this.keys[e.code] = false;
            });
        }

        setupTouchControls() {
            const touchLayer = document.getElementById('touchControlsLayer');
            const hasTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
            if (hasTouch && touchLayer) {
                touchLayer.style.display = 'block';
            }

            const joystickBase = document.getElementById('touchJoystickBase');
            const joystickKnob = document.getElementById('touchJoystickKnob');

            if (joystickBase && joystickKnob) {
                let activeTouchId = null;
                // Titik tengah & jangkauan analog (sebelumnya tidak dideklarasikan sehingga analog error di HP).
                let startX = 0;
                let startY = 0;
                let maxDist = 40;

                joystickBase.addEventListener('touchstart', (e) => {
                    e.preventDefault();
                    if (activeTouchId !== null) return;
                    const touch = e.changedTouches[0];
                    activeTouchId = touch.identifier;
                    const rect = joystickBase.getBoundingClientRect();
                    startX = rect.left + rect.width / 2;
                    startY = rect.top + rect.height / 2;
                    maxDist = Math.max(24, (rect.width - joystickKnob.offsetWidth) / 2);
                    this.touchInput.active = true;
                    this.updateJoystick(touch.clientX, touch.clientY, startX, startY, maxDist, joystickKnob);
                }, { passive: false });

                window.addEventListener('touchmove', (e) => {
                    if (!this.touchInput.active || activeTouchId === null) return;
                    for (let i = 0; i < e.changedTouches.length; i++) {
                        const touch = e.changedTouches[i];
                        if (touch.identifier === activeTouchId) {
                            e.preventDefault();
                            this.updateJoystick(touch.clientX, touch.clientY, startX, startY, maxDist, joystickKnob);
                            break;
                        }
                    }
                }, { passive: false });

                const endTouch = (e) => {
                    if (activeTouchId === null) return;
                    for (let i = 0; i < e.changedTouches.length; i++) {
                        const touch = e.changedTouches[i];
                        if (touch.identifier === activeTouchId) {
                            this.touchInput.active = false;
                            this.touchInput.x = 0;
                            this.touchInput.y = 0;
                            joystickKnob.style.transform = `translate(0px, 0px)`;
                            activeTouchId = null;
                            break;
                        }
                    }
                };

                window.addEventListener('touchend', endTouch, { passive: false });
                window.addEventListener('touchcancel', endTouch, { passive: false });
                joystickBase.addEventListener('contextmenu', (e) => e.preventDefault());
            }

            const btnJump = document.getElementById('touchBtnJump');
            if (btnJump) {
                btnJump.addEventListener('click', () => this.jump());
                btnJump.addEventListener('contextmenu', (e) => e.preventDefault());
            }

            const btnInteract = document.getElementById('touchBtnInteract');
            if (btnInteract) {
                btnInteract.addEventListener('click', () => {
                    if (this.currentNearbyStation) this.openStationQuiz(this.currentNearbyStation);
                });
                btnInteract.addEventListener('contextmenu', (e) => e.preventDefault());
            }
        }

        updateJoystick(clientX, clientY, startX, startY, maxDist, knob) {
            const dx = clientX - startX;
            const dy = clientY - startY;
            const dist = Math.hypot(dx, dy);
            const clampedDist = Math.min(dist, maxDist);
            const angle = Math.atan2(dy, dx);

            const knobX = Math.cos(angle) * clampedDist;
            const knobY = Math.sin(angle) * clampedDist;

            knob.style.transform = `translate(${knobX}px, ${knobY}px)`;
            this.touchInput.x = knobX / maxDist;
            this.touchInput.y = knobY / maxDist;
        }

        jump() {
            if (this.player.isJumping) return;
            this.player.isJumping = true;
            this.player.vz = 5.6;
            audioGame.playJump();

            // Dust particles
            for (let i = 0; i < 4; i++) {
                this.particles.push({
                    x: this.player.x + (Math.random() - 0.5) * 16,
                    y: this.player.y + 4,
                    vx: (Math.random() - 0.5) * 1.5,
                    vy: -Math.random() * 0.8,
                    life: 1,
                    color: 'rgba(255, 255, 255, 0.7)',
                    size: 4
                });
            }
        }

        triggerEmote(emoteKey) {
            this.player.emote = emoteKey;
            this.player.emoteTimer = 180; // ~3 detik
            audioGame.playEmote();
            this.broadcastMyPosition(true);
        }

        /* ---------------- BUILD PIXEL ART WORLD ---------------- */
        buildWorld() {
            this.groundTiles = [];
            this.props = [];

            if (this.theme === 'taman_pantai') {
                this.buildWorldPantai();
            } else if (this.theme === 'taman_sekolah') {
                this.buildWorldSekolah();
            } else {
                this.buildWorldTaman();
            }
        }

        buildWorldTaman() {
            const grassVariations = ['tiles/rumput_1.png', 'tiles/rumput_2.png', 'tiles/rumput_3.png', 'tiles/rumput_4.png'];

            // 1. Base Ground (Grass with flower/high grass patches)
            for (let r = 0; r < this.rows; r++) {
                const row = [];
                for (let c = 0; c < this.cols; c++) {
                    let tile = grassVariations[(c * 7 + r * 13) % grassVariations.length];
                    if ((c + r) % 11 === 0) tile = 'tiles/rumput_bunga.png';
                    else if ((c * r) % 17 === 0) tile = 'tiles/rumput_tinggi.png';

                    // Central Plaza (Paving Batu) di Cols 18..25, Rows 12..18
                    if (c >= 18 && c <= 25 && r >= 12 && r <= 18) {
                        tile = 'tiles/paving_batu.png';
                    }

                    // Playground Sandbox dengan Autotile jalan tanah yang halus
                    if (c >= 8 && c <= 13 && r >= 14 && r <= 17) {
                        if (c === 8 && r === 14) tile = 'tiles/jalan_tanah/nw.png';
                        else if (c === 13 && r === 14) tile = 'tiles/jalan_tanah/ne.png';
                        else if (c === 8 && r === 17) tile = 'tiles/jalan_tanah/sw.png';
                        else if (c === 13 && r === 17) tile = 'tiles/jalan_tanah/se.png';
                        else if (r === 14) tile = 'tiles/jalan_tanah/n.png';
                        else if (r === 17) tile = 'tiles/jalan_tanah/s.png';
                        else if (c === 8) tile = 'tiles/jalan_tanah/w.png';
                        else if (c === 13) tile = 'tiles/jalan_tanah/e.png';
                        else tile = 'tiles/jalan_tanah/c.png';
                    }

                    row.push(tile);
                }
                this.groundTiles.push(row);
            }

            // 2. Props & Playground Equipment Placement
            this.props = [
                // Central Plaza Props (Air Mancur, Lampu, Bendera, Bangku)
                { type: 'fountain', x: 1056, y: 740, w: 150, h: 132, depthY: 790 },
                { type: 'flag', x: 864, y: 580, w: 54, h: 102, depthY: 620 },
                { type: 'flag', x: 1248, y: 580, w: 54, h: 102, depthY: 620 },
                { type: 'lamp', x: 864, y: 860, w: 54, h: 126, depthY: 900 },
                { type: 'lamp', x: 1248, y: 860, w: 54, h: 126, depthY: 900 },
                { type: 'bench_h', x: 960, y: 580, w: 102, h: 66, depthY: 620 },
                { type: 'bench_h', x: 1152, y: 580, w: 102, h: 66, depthY: 620 },
                { type: 'trash', x: 1056, y: 580, w: 48, h: 54, depthY: 610 },

                // Playground Equipment in Sand Area
                { type: 'ayunan', x: 504, y: 760, w: 150, h: 114, depthY: 800 },
                { type: 'slide', x: 440, y: 1080, w: 102, h: 126, depthY: 1120 },

                // East Garden (Kolam, Meja Piknik, Bunga)
                { type: 'pond', x: 1580, y: 920, w: 198, h: 132, depthY: 960 },
                { type: 'picnic', x: 1440, y: 920, w: 102, h: 90, depthY: 960 },
                { type: 'bench_v', x: 1380, y: 840, w: 60, h: 102, depthY: 900 },

                // Welcome Sign
                { type: 'sign', x: 1056, y: 470, w: 78, h: 78, depthY: 510 },

                // Finish line flag
                { type: 'flag', x: 1080, y: 1200, w: 54, h: 102, depthY: 1220 },

                // Perimeter & Grove Trees
                { type: 'tree_big', x: 120, y: 180, w: 96, h: 126, depthY: 240 },
                { type: 'tree_autumn', x: 480, y: 160, w: 96, h: 126, depthY: 220 },
                { type: 'tree_round', x: 740, y: 160, w: 72, h: 102, depthY: 220 },
                { type: 'tree_pine', x: 920, y: 150, w: 54, h: 108, depthY: 210 },
                { type: 'tree_big', x: 1190, y: 150, w: 96, h: 126, depthY: 210 },
                { type: 'tree_round', x: 1370, y: 160, w: 72, h: 102, depthY: 220 },
                { type: 'tree_autumn', x: 1620, y: 160, w: 96, h: 126, depthY: 220 },
                { type: 'tree_pine', x: 1980, y: 180, w: 54, h: 108, depthY: 240 },

                // Bottom Outer Border Trees
                { type: 'tree_big', x: 180, y: 1420, w: 96, h: 126, depthY: 1460 },
                { type: 'tree_round', x: 620, y: 1420, w: 72, h: 102, depthY: 1460 },
                { type: 'tree_autumn', x: 1480, y: 1420, w: 96, h: 126, depthY: 1460 },
                { type: 'tree_big', x: 1920, y: 1420, w: 96, h: 126, depthY: 1460 },

                // Decorative Bushes & Rocks
                { type: 'bush_flower', x: 800, y: 640, w: 54, h: 48, depthY: 660 },
                { type: 'bush_flower', x: 1310, y: 640, w: 54, h: 48, depthY: 660 },
                { type: 'flower_patch', x: 980, y: 860, w: 48, h: 48, depthY: 880 },
                { type: 'flower_patch', x: 1130, y: 860, w: 48, h: 48, depthY: 880 },
                { type: 'rock_big', x: 660, y: 920, w: 72, h: 48, depthY: 940 },
                { type: 'rock_small', x: 1720, y: 980, w: 48, h: 48, depthY: 1000 }
            ];
        }

        buildWorldPantai() {
            const sandVariations = ['tiles/pasir_1.png', 'tiles/pasir_2.png', 'tiles/pasir_3.png'];

            for (let r = 0; r < this.rows; r++) {
                const row = [];
                for (let c = 0; c < this.cols; c++) {
                    let tile;
                    if (r <= 3) {
                        tile = 'tiles/laut_dalam_1.png';
                    } else if (r <= 6) {
                        tile = 'tiles/laut_1.png';
                    } else if (r === 7) {
                        tile = 'tiles/pasir_basah.png';
                    } else {
                        const h = ((c * 73856093) ^ (r * 19349663) ^ 83492791) >>> 0;
                        tile = sandVariations[h % sandVariations.length];
                        if (h % 37 === 0) tile = 'tiles/pasir_kerang.png';
                        else if (h % 41 === 0) tile = 'tiles/pasir_jejak_kaki.png';
                    }

                    // Dermaga Kayu vertikal membentang ke laut (Cols 20..22, Rows 2..8)
                    if (c >= 20 && c <= 22 && r >= 2 && r <= 8) {
                        tile = 'tiles/dermaga_vertikal.png';
                    }

                    row.push(tile);
                }
                this.groundTiles.push(row);
            }

            this.props = [
                // Pohon Kelapa Sepanjang Pantai (Pesisir & Tepi Dunia)
                { type: 'palm', x: 160, y: 560, w: 108, h: 144, depthY: 600 },
                { type: 'palm_bent', x: 300, y: 540, w: 120, h: 144, depthY: 580 },
                { type: 'palm', x: 1850, y: 540, w: 108, h: 144, depthY: 580 },
                { type: 'palm_bent', x: 1980, y: 560, w: 120, h: 144, depthY: 600 },
                { type: 'palm', x: 220, y: 1380, w: 108, h: 144, depthY: 1420 },
                { type: 'palm_bent', x: 740, y: 1400, w: 120, h: 144, depthY: 1440 },
                { type: 'palm', x: 1420, y: 1400, w: 108, h: 144, depthY: 1440 },
                { type: 'palm_bent', x: 1880, y: 1380, w: 120, h: 144, depthY: 1420 },

                // Area Santai Payung & Kursi Pantai
                { type: 'umbrella_red', x: 620, y: 680, w: 120, h: 132, depthY: 720 },
                { type: 'chair', x: 670, y: 700, w: 60, h: 84, depthY: 720 },
                { type: 'umbrella_blue', x: 1460, y: 680, w: 120, h: 132, depthY: 720 },
                { type: 'chair_orange', x: 1510, y: 700, w: 60, h: 84, depthY: 720 },

                // Area Tengah: Istana Pasir, Handuk, Bola Pantai
                { type: 'sandcastle', x: 1056, y: 780, w: 84, h: 72, depthY: 800 },
                { type: 'towel_yellow', x: 960, y: 780, w: 54, h: 84, depthY: 800 },
                { type: 'towel_pink', x: 1150, y: 780, w: 54, h: 84, depthY: 800 },
                { type: 'beach_ball', x: 1010, y: 830, w: 42, h: 42, depthY: 840 },

                // Bangunan Pesisir: Kios Es Kelapa & Menara Penjaga Pantai
                { type: 'kiosk', x: 1680, y: 640, w: 162, h: 162, depthY: 700 },
                { type: 'lifeguard', x: 460, y: 600, w: 114, h: 174, depthY: 660 },

                // Perlengkapan & Wahana: Papan Selancar, Perahu di laut dekat dermaga
                { type: 'surfboard', x: 760, y: 560, w: 42, h: 108, depthY: 580 },
                { type: 'surfboard_red', x: 1360, y: 560, w: 42, h: 108, depthY: 580 },
                { type: 'boat', x: 860, y: 340, w: 162, h: 84, depthY: 370 },
                { type: 'lifering', x: 1080, y: 440, w: 48, h: 48, depthY: 460 },

                // Suasana Pantai Selatan: Api Unggun & Peti Harta
                { type: 'campfire', x: 1056, y: 1120, w: 60, h: 66, depthY: 1140 },
                { type: 'chest', x: 1740, y: 1080, w: 60, h: 54, depthY: 1100 },
                { type: 'bucket', x: 850, y: 940, w: 54, h: 48, depthY: 960 },

                // Karang, Kerang, Bintang Laut & Kepiting
                { type: 'reef', x: 350, y: 480, w: 78, h: 54, depthY: 500 },
                { type: 'reef', x: 1780, y: 480, w: 78, h: 54, depthY: 500 },
                { type: 'starfish', x: 780, y: 720, w: 42, h: 42, depthY: 740 },
                { type: 'seashell', x: 1320, y: 720, w: 36, h: 30, depthY: 740 },
                { type: 'crab', x: 920, y: 460, w: 54, h: 42, depthY: 480 },
                { type: 'crab', x: 1220, y: 460, w: 54, h: 42, depthY: 480 }
            ];
        }

        buildWorldSekolah() {
            for (let r = 0; r < this.rows; r++) {
                const row = [];
                for (let c = 0; c < this.cols; c++) {
                    let tile = 'tiles/paving_conblock.png';

                    // Gedung Kelas Sekolah (Atap & Dinding Fasad)
                    if (r <= 1) {
                        tile = 'tiles/atap_genteng.png';
                    } else if (r <= 3) {
                        if (c === 8 || c === 21 || c === 34) tile = 'tiles/pintu_kelas.png';
                        else if ((c % 4) === 0) tile = 'tiles/dinding_jendela.png';
                        else tile = 'tiles/dinding_kelas.png';
                    } else if (r <= 6) {
                        // Koridor / Teras Sekolah
                        tile = 'tiles/keramik.png';
                    } else {
                        // Lapangan Olahraga Semen (Cols 9..34, Rows 12..26)
                        if (c >= 9 && c <= 34 && r >= 12 && r <= 26) {
                            if (r === 12 && c === 9) tile = 'tiles/lapangan_garis_sudut_nw.png';
                            else if (r === 12 && c === 34) tile = 'tiles/lapangan_garis_sudut_ne.png';
                            else if (r === 26 && c === 9) tile = 'tiles/lapangan_garis_sudut_sw.png';
                            else if (r === 26 && c === 34) tile = 'tiles/lapangan_garis_sudut_se.png';
                            else if (r === 12 || r === 26) tile = 'tiles/lapangan_garis_h.png';
                            else if (c === 9 || c === 34) tile = 'tiles/lapangan_garis_v.png';
                            else if (c === 21 && r === 19) tile = 'tiles/lapangan_garis_silang.png';
                            else tile = 'tiles/lapangan.png';
                        }
                    }

                    row.push(tile);
                }
                this.groundTiles.push(row);
            }

            this.props = [
                // Tiang Bendera Merah Putih di Tengah Halaman Depan
                { type: 'school_flag', x: 1056, y: 540, w: 72, h: 222, depthY: 570 },

                // Ring Basket & Bola Olahraga di Lapangan
                { type: 'hoop', x: 480, y: 940, w: 108, h: 180, depthY: 960 },
                { type: 'hoop', x: 1632, y: 940, w: 108, h: 180, depthY: 960 },
                { type: 'basketball', x: 560, y: 960, w: 42, h: 42, depthY: 970 },
                { type: 'soccerball', x: 1550, y: 960, w: 42, h: 42, depthY: 970 },

                // Papan Pengumuman / Mading Sekolah
                { type: 'mading', x: 800, y: 460, w: 138, h: 120, depthY: 480 },
                { type: 'mading', x: 1310, y: 460, w: 138, h: 120, depthY: 480 },

                // Perlengkapan Belajar Terbuka di Koridor Kelas
                { type: 'whiteboard', x: 950, y: 340, w: 156, h: 120, depthY: 360 },
                { type: 'desk', x: 1056, y: 350, w: 84, h: 102, depthY: 370 },
                { type: 'bookshelf', x: 1160, y: 340, w: 102, h: 132, depthY: 360 },
                { type: 'locker', x: 1350, y: 340, w: 108, h: 120, depthY: 360 },

                // Kantin Sekolah & Tempat Sampah 3 Jenis
                { type: 'canteen_cart', x: 360, y: 680, w: 162, h: 150, depthY: 710 },
                { type: 'trash_3', x: 520, y: 490, w: 144, h: 78, depthY: 510 },
                { type: 'trash_3', x: 1580, y: 490, w: 144, h: 78, depthY: 510 },

                // Parkir Sepeda Siswa
                { type: 'bike', x: 300, y: 500, w: 108, h: 72, depthY: 520 },
                { type: 'bike', x: 410, y: 500, w: 108, h: 72, depthY: 520 },

                // Pot-Pot Tanaman Penghias Teras Kelas
                { type: 'plant_pot', x: 660, y: 460, w: 54, h: 84, depthY: 480 },
                { type: 'plant_pot', x: 1440, y: 460, w: 54, h: 84, depthY: 480 },
                { type: 'plant_pot', x: 890, y: 460, w: 54, h: 84, depthY: 480 },
                { type: 'plant_pot', x: 1220, y: 460, w: 54, h: 84, depthY: 480 }
            ];
        }

        setupStations() {
            this.stations = [];
            const numQuestions = (typeof QUESTIONS !== 'undefined' && QUESTIONS.length > 0) ? QUESTIONS.length : 5;

            let basePositions = [];
            if (this.theme === 'taman_pantai') {
                basePositions = [
                    { x: 1056, y: 460, name: 'Pos Dermaga Pantai' },
                    { x: 520, y: 640, name: 'Pos Menara Penjaga' },
                    { x: 1600, y: 660, name: 'Pos Kios Es Kelapa' },
                    { x: 720, y: 920, name: 'Pos Payung Pesisir' },
                    { x: 1056, y: 1060, name: 'Pos Api Unggun' },
                    { x: 1420, y: 960, name: 'Pos Peti Karang' },
                    { x: 1056, y: 740, name: 'Pos Istana Pasir' },
                    { x: 1700, y: 1080, name: 'Pos Pantai Timur' }
                ];
            } else if (this.theme === 'taman_sekolah') {
                basePositions = [
                    { x: 1056, y: 640, name: 'Pos Tiang Bendera' },
                    { x: 580, y: 840, name: 'Pos Ring Basket Barat' },
                    { x: 1540, y: 840, name: 'Pos Ring Basket Timur' },
                    { x: 860, y: 520, name: 'Pos Mading Sekolah' },
                    { x: 420, y: 740, name: 'Pos Kantin Sekolah' },
                    { x: 1056, y: 960, name: 'Pos Tengah Lapangan' },
                    { x: 1160, y: 440, name: 'Pos Koridor Kelas' },
                    { x: 380, y: 560, name: 'Pos Parkir Sepeda' }
                ];
            } else {
                basePositions = [
                    { x: 1056, y: 620, name: 'Pos Air Mancur Tengah' },
                    { x: 550, y: 680, name: 'Pos Arena Bermain' },
                    { x: 1540, y: 700, name: 'Pos Kebun Inspirasi' },
                    { x: 740, y: 980, name: 'Pos Lapangan Barat' },
                    { x: 1360, y: 980, name: 'Pos Kolam Sains' },
                    { x: 1056, y: 1060, name: 'Pos Garis Finish' },
                    { x: 800, y: 500, name: 'Pos Gazebo Utara' },
                    { x: 1300, y: 500, name: 'Pos Gerbang Sains' }
                ];
            }

            for (let i = 0; i < numQuestions; i++) {
                let pos = basePositions[i % basePositions.length];
                if (i >= basePositions.length) {
                    const angle = (i / numQuestions) * Math.PI * 2;
                    pos = {
                        x: 1056 + Math.cos(angle) * 400,
                        y: 780 + Math.sin(angle) * 280,
                        name: `Pos Petualangan #${i + 1}`
                    };
                }

                this.stations.push({
                    index: i,
                    number: i + 1,
                    name: pos.name,
                    x: pos.x,
                    y: pos.y,
                    isSolved: false,
                    questionData: QUESTIONS[i] || null
                });
            }
        }

        setupClassmates() {
            // Mode Multiplayer Nyata (Reverb WebSockets)
            this.classmates = [];
            this.classmatesMap = new Map();
        }

        /* ---------------- WEBSOCKET MULTIPLAYER REALTIME (REVERB) ---------------- */
        initRealtimeWebSocket() {
            if (!ROOM_DATA.code) return;
            this.lastMoveBroadcast = 0;
            this.lastFullBroadcast = 0;
            this.netSmooth = window.NetSmooth ? window.NetSmooth.create() : null;
            if (IS_SPECTATOR) this.setupSpectatorPanel();

            const connectChannel = () => {
                if (!window.Echo) {
                    setTimeout(connectChannel, 150);
                    return;
                }

                try {
                    // Sub-Room aktif: tiap arena punya channel sendiri (pesan gerak tidak dikirim ke arena lain).
                    // Guru (penonton) bergabung ke semua arena agar tetap bisa memantau "Semua".
                    const base = 'game.' + ROOM_DATA.code;
                    const channelNames = !SUB_ROOMS_ON ? [base]
                        : (IS_SPECTATOR ? Array.from({ length: SUB_ROOMS_COUNT }, (_, k) => base + '.a' + (k + 1)) : [base + '.a' + MY_ARENA]);
                    channelNames.forEach((channelName, idx) => {
                        const ch = window.Echo.join(channelName);
                        if (idx === 0) this.gameChannel = ch;

                        ch.here((members) => {
                            members.forEach(m => {
                                if (m.role === 'host') return; // guru = penonton, tidak punya karakter
                                if (String(m.id) !== String(MY_PLAYER_ID)) {
                                    this.classmatesMap.set(String(m.id), {
                                        id: m.id,
                                        arena: m.arena,
                                        name: m.name || 'Teman',
                                        character: m.avatar || 'siswa_putra_1',
                                        x: 1056 + (Math.random() - 0.5) * 60,
                                        y: 840 + (Math.random() - 0.5) * 60,
                                        targetX: 1056,
                                        targetY: 840,
                                        dir: 'down',
                                        isMoving: false,
                                        animFrame: 0,
                                        speed: 2.8,
                                        emote: null,
                                        score: m.score || 0
                                    });
                                }
                            });
                            this.classmates = Array.from(this.classmatesMap.values());
                        });

                        ch.joining((m) => {
                            if (m.role === 'host') return;
                            if (String(m.id) !== String(MY_PLAYER_ID)) {
                                this.classmatesMap.set(String(m.id), {
                                    id: m.id,
                                    arena: m.arena,
                                    name: m.name || 'Teman',
                                    character: m.avatar || 'siswa_putra_1',
                                    x: 1056,
                                    y: 840,
                                    targetX: 1056,
                                    targetY: 840,
                                    dir: 'down',
                                    isMoving: false,
                                    animFrame: 0,
                                    speed: 2.8,
                                    emote: null,
                                    score: m.score || 0
                                });
                                this.classmates = Array.from(this.classmatesMap.values());
                            }
                        });

                        ch.leaving((m) => {
                            this.classmatesMap.delete(String(m.id));
                            if (this.netSmooth) this.netSmooth.remove(String(m.id));
                            this.classmates = Array.from(this.classmatesMap.values());
                        });

                        ch.listenForWhisper('player-move', (data) => {
                            if (!data || !data.id || String(data.id) === String(MY_PLAYER_ID)) return;
                            const key = String(data.id);
                            if (this.netSmooth) this.netSmooth.push(key, data.x, data.y, data.t);
                            let c = this.classmatesMap.get(key);
                            if (!c) {
                                c = {
                                    id: data.id,
                                    name: data.name || 'Teman',
                                    character: data.character || 'siswa_putra_1',
                                    x: data.x,
                                    y: data.y,
                                    targetX: data.x,
                                    targetY: data.y,
                                    dir: data.dir || 'down',
                                    isMoving: !!data.isMoving,
                                    animFrame: 0,
                                    speed: 2.8,
                                    emote: data.emote || null,
                                    score: data.score || 0,
                                    arena: data.arena
                                };
                                this.classmatesMap.set(key, c);
                            } else {
                                c.targetX = data.x;
                                c.targetY = data.y;
                                c.dir = data.dir || c.dir;
                                c.isMoving = !!data.isMoving;
                                c.character = data.character || c.character;
                                if (data.name) c.name = data.name;
                                if (data.emote) c.emote = data.emote;
                                if (data.score !== undefined) c.score = data.score;
                                if (data.arena !== undefined) c.arena = data.arena;
                            }
                            this.classmates = Array.from(this.classmatesMap.values());
                        });

                        ch.listenForWhisper('game-ended', () => {
                            this.onGameEndedByTeacher();
                        });
                        ch.listen('.GameSessionFinished', () => {
                            this.onGameEndedByTeacher();
                        });
                    });
                } catch (e) {
                    console.warn('Realtime playground join error:', e);
                }
            };

            connectChannel();
        }

        broadcastMyPosition(force = false) {
            if (IS_SPECTATOR || !this.gameChannel || !this.player || this.gameFinished) return;
            const now = performance.now();
            if (!force && now - this.lastMoveBroadcast < 80) return;
            this.lastMoveBroadcast = now;

            const msg = {
                id: MY_PLAYER_ID,
                x: Math.round(this.player.x),
                y: Math.round(this.player.y),
                dir: this.player.dir,
                isMoving: this.player.isMoving,
                arena: MY_ARENA,
                t: Date.now()
            };
            if (this.player.emote) msg.emote = this.player.emote;
            // Data yang jarang berubah cukup tiap 2 detik (penerima menyimpan nilai terakhir).
            if (force || Date.now() - this.lastFullBroadcast > 2000) {
                this.lastFullBroadcast = Date.now();
                msg.name = this.player.name;
                msg.character = this.player.character;
                msg.score = this.player.score;
            }
            this.gameChannel.whisper('player-move', msg);
        }

        setupUIHandlers() {
            // Proximity Prompt Click
            document.getElementById('proximityPrompt')?.addEventListener('click', () => {
                if (this.currentNearbyStation) this.openStationQuiz(this.currentNearbyStation);
            });

            // Close Quiz Modal Button
            document.getElementById('btnCloseQuizModal')?.addEventListener('click', () => {
                this.closeQuizModal();
            });

            // Avatar Customizer Modal Handlers
            const avatarModal = document.getElementById('avatarModalBackdrop');
            document.getElementById('btnOpenAvatarModal')?.addEventListener('click', () => {
                avatarModal?.classList.add('active');
            });
            document.getElementById('btnCloseAvatarModal')?.addEventListener('click', () => {
                avatarModal?.classList.remove('active');
            });

            // Character Card Selection
            document.querySelectorAll('#characterSelectionGrid .char-select-card').forEach(card => {
                card.addEventListener('click', () => {
                    document.querySelectorAll('#characterSelectionGrid .char-select-card').forEach(c => c.classList.remove('active'));
                    card.classList.add('active');
                    this.player.character = card.dataset.char;
                });
            });

            document.getElementById('btnSaveAvatar')?.addEventListener('click', () => {
                avatarModal?.classList.remove('active');
            });

            // Fullscreen
            document.getElementById('btnToggleFullscreen')?.addEventListener('click', () => {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                } else {
                    document.exitFullscreen().catch(() => {});
                }
            });

            // Victory Modal
            document.getElementById('btnContinueExploring')?.addEventListener('click', () => {
                document.getElementById('victoryModalBackdrop')?.classList.remove('active');
            });
        }

        /* ---------------- QUIZ & EVALUATION MECHANICS ---------------- */
        openStationAsHost(station) {
            audioGame.playPortalEnter();
            const modal = document.getElementById('quizModalBackdrop');
            const titleEl = document.getElementById('quizPosTitle');
            const questionEl = document.getElementById('quizQuestionText');
            const optionsContainer = document.getElementById('quizOptionsContainer');
            const feedbackBox = document.getElementById('quizFeedbackBox');
            const feedbackText = document.getElementById('quizFeedbackText');
            const feedbackIcon = document.getElementById('quizFeedbackIcon');
            const timerBar = document.getElementById('quizTimerBar');
            const timerText = document.getElementById('quizTimerText');

            if (!modal) return;
            if (this.quizTimerInterval) clearInterval(this.quizTimerInterval);

            const qData = station.questionData || {};
            const qText = qData.pertanyaan || qData.question || qData.soal || 'Soal tidak tersedia';
            titleEl.innerHTML = `👑 Pos Kuis #${station.number}: ${station.name} <span style="font-size:11px;background:#f59e0b;color:#111;padding:2px 8px;border-radius:99px;font-weight:800;margin-left:6px;">MODE GURU</span>`;
            questionEl.textContent = qText;

            timerBar.style.width = '100%';
            timerText.textContent = '👑 Host';

            const imgWrap = document.getElementById('quizQuestionImageWrap');
            const imgEl = document.getElementById('quizQuestionImage');
            const imgSrc = qData.image || qData.gambar;
            if (imgWrap && imgEl) {
                if (imgSrc) {
                    imgEl.src = imgSrc.startsWith('http') || imgSrc.startsWith('/') ? imgSrc : `/storage/${imgSrc}`;
                    imgWrap.style.display = 'block';
                } else {
                    imgEl.src = '';
                    imgWrap.style.display = 'none';
                }
            }

            optionsContainer.innerHTML = '';
            let opts = [];
            if (Array.isArray(qData.options) && qData.options.length > 0) {
                opts = qData.options.map(o => typeof o === 'object' && o !== null ? (o.teks || o.text || '') : String(o));
            } else if (Array.isArray(qData.pilihan)) {
                opts = qData.pilihan.map(p => typeof p === 'object' && p !== null ? (p.teks || p.text || '') : String(p));
            }
            const tags = ['A', 'B', 'C', 'D', 'E'];

            let correctIdx = 0;
            if (typeof qData.jawaban === 'number') correctIdx = qData.jawaban;
            else if (typeof qData.answer === 'number') correctIdx = qData.answer;
            else if (typeof qData.correct_answer === 'number') correctIdx = qData.correct_answer;
            else if (Array.isArray(qData.pilihan)) {
                const f = qData.pilihan.findIndex(p => p.benar || p.is_correct);
                if (f >= 0) correctIdx = f;
            }

            opts.forEach((optText, optIdx) => {
                const btn = document.createElement('button');
                btn.className = 'quiz-option-btn' + (optIdx === correctIdx ? ' correct-host' : '');
                btn.style.borderColor = (optIdx === correctIdx) ? '#10b981' : '';
                btn.style.background = (optIdx === correctIdx) ? 'rgba(16, 185, 129, 0.2)' : '';
                btn.innerHTML = `
                    <span class="option-tag">${tags[optIdx]}</span>
                    <span>${escGameText(optText)} ${optIdx === correctIdx ? '✅ (Kunci Jawaban)' : ''}</span>
                `;
                optionsContainer.appendChild(btn);
            });

            feedbackBox.className = 'quiz-feedback-box correct';
            feedbackBox.style.display = 'flex';
            feedbackIcon.className = 'bi bi-award-fill text-warning fs-5';
            const expText = qData.pembahasan || qData.explanation || 'Kunci jawaban telah diverifikasi.';
            feedbackText.innerHTML = `<strong>Tinjauan Soal Guru:</strong> Kunci Jawaban adalah <strong>Opsi ${tags[correctIdx]}: ${escGameText(opts[correctIdx])}</strong>.<br><span style="font-size:12px;opacity:0.9;">💡 ${escGameText(expText)}</span>`;

            modal.classList.add('active');
        }

        openStationQuiz(station) {
            if (!station || !station.questionData) return;
            if (IS_SPECTATOR) return; // penonton tidak mengerjakan / membuka pos kuis

            if (typeof IS_HOST !== 'undefined' && IS_HOST) {
                this.openStationAsHost(station);
                return;
            }

            this.activeQuizStation = station;
            audioGame.playPortalEnter();

            const modal = document.getElementById('quizModalBackdrop');
            const titleEl = document.getElementById('quizPosTitle');
            const questionEl = document.getElementById('quizQuestionText');
            const optionsContainer = document.getElementById('quizOptionsContainer');
            const feedbackBox = document.getElementById('quizFeedbackBox');
            const timerBar = document.getElementById('quizTimerBar');
            const timerText = document.getElementById('quizTimerText');

            if (!modal) return;

            const qData = station.questionData || {};
            const qText = qData.pertanyaan || qData.question || qData.soal || 'Pertanyaan Kuis';
            titleEl.textContent = `Pos Kuis #${station.number}: ${station.name}`;
            questionEl.textContent = qText;
            feedbackBox.className = 'quiz-feedback-box';
            feedbackBox.style.display = 'none';

            // Tampilkan gambar soal jika tersedia
            const imgWrap = document.getElementById('quizQuestionImageWrap');
            const imgEl = document.getElementById('quizQuestionImage');
            const imgSrc = qData.image || qData.gambar;
            if (imgWrap && imgEl) {
                if (imgSrc) {
                    imgEl.src = imgSrc.startsWith('http') || imgSrc.startsWith('/') ? imgSrc : `/storage/${imgSrc}`;
                    imgWrap.style.display = 'block';
                } else {
                    imgEl.src = '';
                    imgWrap.style.display = 'none';
                }
            }

            optionsContainer.innerHTML = '';
            let opts = [];
            if (Array.isArray(qData.options) && qData.options.length > 0) {
                opts = qData.options.map(o => typeof o === 'object' && o !== null ? (o.teks || o.text || '') : String(o));
            } else if (Array.isArray(qData.pilihan)) {
                opts = qData.pilihan.map(p => typeof p === 'object' && p !== null ? (p.teks || p.text || '') : String(p));
            }
            const tags = ['A', 'B', 'C', 'D', 'E'];

            opts.forEach((optText, optIdx) => {
                const btn = document.createElement('button');
                btn.className = 'quiz-option-btn';
                btn.innerHTML = `
                    <span class="option-tag">${tags[optIdx]}</span>
                    <span>${escGameText(optText)}</span>
                `;
                btn.addEventListener('click', () => {
                    this.handleAnswerSelection(optIdx, station, btn);
                });
                optionsContainer.appendChild(btn);
            });

            // Start countdown timer sesuai setelan waktu kuis di create quiz
            const qTime = parseInt(qData.time_limit || qData.durasi || qData.duration, 10);
            let timeLeft = (qTime && qTime > 0) ? qTime : (parseInt(ROOM_DATA.timeLimit, 10) > 0 && parseInt(ROOM_DATA.timeLimit, 10) <= 300 ? parseInt(ROOM_DATA.timeLimit, 10) : 30);
            const maxTime = timeLeft;
            if (this.quizTimerInterval) clearInterval(this.quizTimerInterval);

            timerBar.style.width = '100%';
            timerText.textContent = `${timeLeft}s`;

            this.quizTimerInterval = setInterval(() => {
                timeLeft--;
                const percent = Math.max(0, (timeLeft / maxTime) * 100);
                timerBar.style.width = `${percent}%`;
                timerText.textContent = `${timeLeft}s`;

                if (timeLeft <= 0) {
                    clearInterval(this.quizTimerInterval);
                    this.handleQuizTimeout(station);
                }
            }, 1000);

            modal.classList.add('active');
        }

        handleAnswerSelection(selectedIdx, station, clickedBtn) {
            if (this.quizTimerInterval) clearInterval(this.quizTimerInterval);

            this.player.attemptsCount++;
            const qData = station.questionData || {};
            let correctIdx = 0;
            if (typeof qData.jawaban === 'number') correctIdx = qData.jawaban;
            else if (typeof qData.answer === 'number') correctIdx = qData.answer;
            else if (typeof qData.correct_answer === 'number') correctIdx = qData.correct_answer;
            else if (Array.isArray(qData.pilihan)) {
                const f = qData.pilihan.findIndex(p => p.benar || p.is_correct);
                if (f >= 0) correctIdx = f;
            }

            const isCorrect = (selectedIdx === correctIdx);
            this.submitAnswerToBackend(station.index, selectedIdx);
            const feedbackBox = document.getElementById('quizFeedbackBox');
            const feedbackText = document.getElementById('quizFeedbackText');
            const feedbackIcon = document.getElementById('quizFeedbackIcon');
            const allOptionBtns = document.querySelectorAll('.quiz-option-btn');

            allOptionBtns.forEach(b => b.disabled = true);

            let opts = [];
            if (Array.isArray(qData.options) && qData.options.length > 0) {
                opts = qData.options.map(o => typeof o === 'object' && o !== null ? (o.teks || o.text || '') : String(o));
            } else if (Array.isArray(qData.pilihan)) {
                opts = qData.pilihan.map(p => typeof p === 'object' && p !== null ? (p.teks || p.text || '') : String(p));
            }
            this.answersHistory = this.answersHistory || [];
            this.answersHistory.push({
                question: qData.pertanyaan || qData.question || qData.soal || `Pos #${station.number}`,
                isCorrect: isCorrect,
                selectedOption: opts[selectedIdx] ?? `Pilihan ${selectedIdx + 1}`,
                correctKey: opts[correctIdx] ?? 'Kunci Terverifikasi',
                explanation: qData.pembahasan || qData.explanation || 'Tantangan pos petualangan telah tercatat.'
            });

            if (isCorrect) {
                this.player.correctCount++;
                clickedBtn.classList.add('correct');
                feedbackBox.className = 'quiz-feedback-box correct';
                feedbackBox.style.display = 'flex';
                feedbackText.textContent = 'Jawaban tersimpan! Pos berhasil dituntaskan! 🎉 (Kunci & pembahasan ada di akhir permainan)';
                feedbackIcon.className = 'bi bi-check-circle-fill text-success fs-5';

                audioGame.playCorrect();
                confetti({ particleCount: 50, spread: 60, origin: { y: 0.6 } });

                const basePoints = Math.round(100 / Math.max(1, this.stations.length));
                this.player.score += basePoints;
                this.player.streak++;
                this.player.solvedStations.add(station.index);
                station.isSolved = true;

                this.updateScoreHud();
                this.updatePillsHud();
                this.triggerEmote('bintang');

                setTimeout(() => {
                    this.closeQuizModal();
                    if (this.player.solvedStations.size >= this.stations.length) {
                        this.triggerVictory();
                    }
                }, 1800);
            } else {
                clickedBtn.classList.add('wrong');
                feedbackBox.className = 'quiz-feedback-box wrong';
                feedbackBox.style.display = 'flex';
                feedbackText.textContent = 'Jawaban tersimpan (+0 poin). Kunci & pembahasan lengkap dapat dilihat di akhir permainan.';
                feedbackIcon.className = 'bi bi-x-circle-fill text-danger fs-5';

                audioGame.playWrong();
                this.player.streak = 0;
                this.triggerEmote('ide');

                // Loloskan tanpa nilai (Tandai pos selesai, jangan ditambah poin)
                this.player.solvedStations.add(station.index);
                station.isSolved = true;

                this.updateScoreHud();
                this.updatePillsHud();

                setTimeout(() => {
                    this.closeQuizModal();
                    if (this.player.solvedStations.size >= this.stations.length) {
                        this.triggerVictory();
                    }
                }, 2000);
            }
        }

        handleQuizTimeout(station) {
            this.player.attemptsCount++;
            const qData = station.questionData || {};
            let opts = [];
            if (Array.isArray(qData.options) && qData.options.length > 0) {
                opts = qData.options.map(o => typeof o === 'object' && o !== null ? (o.teks || o.text || '') : String(o));
            } else if (Array.isArray(qData.pilihan)) {
                opts = qData.pilihan.map(p => typeof p === 'object' && p !== null ? (p.teks || p.text || '') : String(p));
            }
            let correctIdx = 0;
            if (typeof qData.jawaban === 'number') correctIdx = qData.jawaban;
            else if (typeof qData.answer === 'number') correctIdx = qData.answer;
            else if (typeof qData.correct_answer === 'number') correctIdx = qData.correct_answer;
            else if (Array.isArray(qData.pilihan)) {
                const f = qData.pilihan.findIndex(p => p.benar || p.is_correct);
                if (f >= 0) correctIdx = f;
            }

            this.answersHistory = this.answersHistory || [];
            this.answersHistory.push({
                question: qData.pertanyaan || qData.question || qData.soal || `Pos #${station.number}`,
                isCorrect: false,
                selectedOption: 'Waktu Habis',
                correctKey: opts[correctIdx] ?? 'Kunci Terverifikasi',
                explanation: qData.pembahasan || qData.explanation || 'Tantangan pos petualangan telah tercatat.'
            });

            const feedbackBox = document.getElementById('quizFeedbackBox');
            const feedbackText = document.getElementById('quizFeedbackText');
            const feedbackIcon = document.getElementById('quizFeedbackIcon');

            document.querySelectorAll('.quiz-option-btn').forEach(b => b.disabled = true);
            feedbackBox.className = 'quiz-feedback-box wrong';
            feedbackBox.style.display = 'flex';
            feedbackText.textContent = 'Waktu habis (+0 poin). Kunci & pembahasan lengkap dapat dilihat di akhir permainan.';
            feedbackIcon.className = 'bi bi-hourglass-bottom text-warning fs-5';

            audioGame.playWrong();

            // Loloskan pos tanpa nilai
            this.player.solvedStations.add(station.index);
            station.isSolved = true;
            this.updateScoreHud();
            this.updatePillsHud();
            this.submitAnswerToBackend(station.index, null); // waktu habis = tidak menjawab

            setTimeout(() => {
                this.closeQuizModal();
                if (this.player.solvedStations.size >= this.stations.length) {
                    this.triggerVictory();
                }
            }, 1800);
        }

        closeQuizModal() {
            if (this.quizTimerInterval) clearInterval(this.quizTimerInterval);
            document.getElementById('quizModalBackdrop')?.classList.remove('active');
            this.activeQuizStation = null;
        }

        /* ---------------- DETEKSI AKHIR GAME DARI GURU (REALTIME POLLING) ---------------- */
        startRoomStatusPolling() {
            if (this.roomStatusTimer) clearInterval(this.roomStatusTimer);
            if (!ROOM_DATA.code || ROOM_DATA.code === 'DEMO99') return;
            this.roomStatusTimer = setInterval(async () => {
                if (this.gameFinished) return;
                try {
                    const response = await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/status`, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) return;
                    const data = await response.json();
                    if (data.status === 'finished') {
                        this.onGameEndedByTeacher();
                    }
                } catch (e) {
                    // Ignore transient network errors
                }
            }, 3000);
        }

        onGameEndedByTeacher() {
            if (this.gameFinished) return;
            this.gameFinished = true;
            if (this.roomStatusTimer) clearInterval(this.roomStatusTimer);
            if (this.quizTimerInterval) clearInterval(this.quizTimerInterval);

            // Tutup modal kuis jika sedang aktif
            this.closeQuizModal();

            if (!IS_HOST) {
                if (typeof window.showSessionClosedModal === 'function') {
                    window.showSessionClosedModal(3);
                } else {
                    window.location.href = "{{ url('/') }}";
                }
                return;
            }

            // Ubah teks judul dan deskripsi modal statistik akhir
            const victoryTitle = document.getElementById('victoryModalTitle');
            const victoryDesc = document.getElementById('victoryModalDesc');
            if (victoryTitle) victoryTitle.textContent = 'Permainan Telah Diakhiri!';
            if (victoryDesc) victoryDesc.textContent = 'Bapak/Ibu Guru telah mengakhiri sesi permainan ini. Berikut ringkasan statistik perolehan nilaimu:';

            this.triggerVictory(true);
        }

        // Server menilai jawaban pertama tiap pos (percobaan ulang tidak menambah nilai).
        submitAnswerToBackend(questionIndex, answerIndex) {
            if (!ROOM_DATA.code || ROOM_DATA.code === 'DEMO99' || !QUESTIONS[questionIndex]) return;
            fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/submit-task`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                // Format API yang berlaku: task_id "q_{nomor soal}" + pilihan; nilai dihitung server.
                body: JSON.stringify({ task_id: `q_${questionIndex}`, option_index: answerIndex, answer_index: answerIndex })
            }).catch(err => console.warn('Sync progress warning:', err));
        }

        updateScoreHud() {
            const scoreEl = document.getElementById('scoreDisplay');
            if (scoreEl) scoreEl.textContent = this.player.score;
        }

        updatePillsHud() {
            this.stations.forEach((st, idx) => {
                const pill = document.getElementById(`quest-pill-${idx}`);
                if (!pill) return;
                if (st.isSolved) {
                    pill.className = 'pos-step-bubble done';
                    pill.innerHTML = '★';
                } else if (idx === this.player.solvedStations.size) {
                    pill.className = 'pos-step-bubble active';
                    pill.innerHTML = `${idx + 1}`;
                } else {
                    pill.className = 'pos-step-bubble';
                    pill.innerHTML = `${idx + 1}`;
                }
            });
        }

        triggerVictory(isEndedByTeacher = false) {
            this.gameFinished = true;
            if (this.roomStatusTimer) clearInterval(this.roomStatusTimer);
            audioGame.playVictory();

            const totalStations = this.stations.length;
            const solvedCount = this.player.solvedStations.size;
            const acc = this.player.attemptsCount > 0 
                ? Math.round((this.player.correctCount / this.player.attemptsCount) * 100) 
                : (solvedCount > 0 ? 100 : 0);

            if (!IS_HOST && typeof window.showStudentEvaluationModal === 'function') {
                window.showStudentEvaluationModal({
                    score: this.player.score,
                    totalQuestions: totalStations,
                    correctCount: solvedCount,
                    rank: 1,
                    totalStudents: (this.classmates?.length || 0) + 1,
                    studentName: CURRENT_PLAYER_NAME,
                    answers: (this.answersHistory && this.answersHistory.length > 0) ? this.answersHistory : this.stations.map((st, idx) => ({
                        question: st.questionData?.pertanyaan || st.questionData?.question || `Pos #${idx + 1}`,
                        isCorrect: st.isSolved,
                        selectedOption: st.isSolved ? 'Berhasil Dipecahkan' : 'Belum Selesai',
                        correctKey: st.questionData?.kunci || 'Kunci Terverifikasi',
                        explanation: st.questionData?.pembahasan || st.questionData?.explanation || 'Tantangan pos petualangan telah tercatat.'
                    }))
                });
                return;
            }

            const duration = 3.5 * 1000;
            const end = Date.now() + duration;

            (function frame() {
                confetti({ particleCount: 7, angle: 60, spread: 55, origin: { x: 0 } });
                confetti({ particleCount: 7, angle: 120, spread: 55, origin: { x: 1 } });
                if (Date.now() < end) requestAnimationFrame(frame);
            })();

            const modal = document.getElementById('victoryModalBackdrop');
            const scoreVal = document.getElementById('victoryFinalScore');
            const answeredVal = document.getElementById('victoryTotalAnswered');
            const accVal = document.getElementById('victoryAccuracy');

            if (scoreVal) scoreVal.textContent = this.player.score;
            if (answeredVal) answeredVal.textContent = `${solvedCount}/${totalStations}`;
            if (accVal) accVal.textContent = `${acc}%`;

            setTimeout(() => {
                modal?.classList.add('active');
            }, 600);
        }

        /* ---------------- GAME LOOP & UPDATE ---------------- */
        loop(timestamp) {
            const dt = (timestamp - this.lastTime) / 1000;
            this.lastTime = timestamp;
            this.animTick += dt;

            this.update(dt);
            this.render();

            if (this.running) {
                requestAnimationFrame((time) => this.loop(time));
            }
        }

        isSameArena(c) {
            if (IS_SPECTATOR) return !this.spectatorArena || Number(c.arena || 1) === this.spectatorArena;
            return !SUB_ROOMS_ON || c.arena === undefined || Number(c.arena) === MY_ARENA;
        }

        /* ---------------- MODE PENONTON GURU ---------------- */
        updateSpectator(dt) {
            this.updateClassmates(dt);

            const target = this.spectateTargetId ? this.classmatesMap.get(String(this.spectateTargetId)) : null;
            if (target) {
                this.player.x = target.x;
                this.player.y = target.y;
            } else {
                // Kamera bebas: tembus rintangan, dibatasi area dunia
                let mx = 0, my = 0;
                if (this.keys['w'] || this.keys['arrowup']) my -= 1;
                if (this.keys['s'] || this.keys['arrowdown']) my += 1;
                if (this.keys['a'] || this.keys['arrowleft']) mx -= 1;
                if (this.keys['d'] || this.keys['arrowright']) mx += 1;
                if (this.touchInput.active) { mx = this.touchInput.x; my = this.touchInput.y; }
                const spd = this.keys['shift'] ? 16 : 9;
                this.player.x = Math.max(0, Math.min(this.worldWidth, this.player.x + mx * spd));
                this.player.y = Math.max(0, Math.min(this.worldHeight, this.player.y + my * spd));
            }

            const targetCamX = this.player.x - this.canvas.width / 2;
            const targetCamY = this.player.y - this.canvas.height / 2;
            this.camera.x += (targetCamX - this.camera.x) * 0.15;
            this.camera.y += (targetCamY - this.camera.y) * 0.15;
            this.camera.x = Math.max(0, Math.min(this.worldWidth - this.canvas.width, this.camera.x));
            this.camera.y = Math.max(0, Math.min(this.worldHeight - this.canvas.height, this.camera.y));
        }

        setupSpectatorPanel() {
            if (document.getElementById('spectatorPanel')) return;
            this.spectateTargetId = null;
            const panel = document.createElement('div');
            panel.id = 'spectatorPanel';
            panel.style.cssText = 'position:fixed;left:12px;bottom:12px;z-index:9000;width:250px;max-height:46vh;overflow:auto;background:rgba(15,23,42,.92);color:#f8fafc;border:1.5px solid rgba(255,255,255,.15);border-radius:14px;padding:10px;font:600 12px Nunito,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.45)';
            panel.innerHTML = '<div style="font-weight:900;font-size:13px;margin-bottom:4px">👁 Mode Penonton Guru</div>'
                + '<div style="color:#94a3b8;font-size:11px;margin-bottom:8px">Klik nama murid untuk mengikuti. Kamera bebas: WASD / tombol arah (Shift = cepat).</div>'
                + '<button type="button" id="spectatorFreeBtn" style="width:100%;margin-bottom:6px;padding:6px 8px;border-radius:9px;border:1px solid #475569;background:#1e293b;color:#f8fafc;font-weight:800;cursor:pointer">🎥 Kamera Bebas</button>'
                + (SUB_ROOMS_ON ? '<div id="spectatorArenaBar" style="display:flex;gap:4px;flex-wrap:wrap;margin-bottom:6px"></div>' : '')
                + '<div id="spectatorList"></div>';
            document.body.appendChild(panel);
            this.spectatorArena = 0;
            this.renderSpectatorArenaBar();
            document.getElementById('spectatorFreeBtn').onclick = () => { this.spectateTargetId = null; this.renderSpectatorList(); };
            setInterval(() => this.renderSpectatorList(), 1000);
            this.renderSpectatorList();
        }

        renderSpectatorArenaBar() {
            const bar = document.getElementById('spectatorArenaBar');
            if (!bar) return;
            const opts = [0];
            for (let a = 1; a <= SUB_ROOMS_COUNT; a++) opts.push(a);
            bar.innerHTML = opts.map(a => `<button type="button" data-arena="${a}" style="flex:1;padding:4px 6px;border-radius:8px;border:1px solid ${this.spectatorArena === a ? '#22d3ee' : '#334155'};background:${this.spectatorArena === a ? 'rgba(34,211,238,.18)' : '#0f172a'};color:#f8fafc;font-weight:800;cursor:pointer;font-size:11px">${a === 0 ? 'Semua' : 'Arena ' + a}</button>`).join('');
            bar.querySelectorAll('[data-arena]').forEach(b => {
                b.onclick = () => { this.spectatorArena = Number(b.getAttribute('data-arena')); this.renderSpectatorArenaBar(); this.renderSpectatorList(); };
            });
        }

        renderSpectatorList() {
            const list = document.getElementById('spectatorList');
            if (!list) return;
            const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
            const players = Array.from(this.classmatesMap.values()).filter(c => this.isSameArena(c)).sort((a, b) => (b.score || 0) - (a.score || 0));
            if (!players.length) {
                list.innerHTML = '<div style="color:#94a3b8;padding:6px 2px">Belum ada murid di taman.</div>';
                return;
            }
            list.innerHTML = players.map(c => {
                const active = String(c.id) === String(this.spectateTargetId);
                return `<button type="button" data-spec-id="${esc(c.id)}" style="display:flex;width:100%;justify-content:space-between;gap:6px;margin-bottom:4px;padding:6px 8px;border-radius:9px;border:1px solid ${active ? '#f59e0b' : '#334155'};background:${active ? 'rgba(245,158,11,.18)' : '#0f172a'};color:#f8fafc;cursor:pointer;text-align:left">`
                    + `<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${active ? '🎯 ' : ''}${esc(c.name)}</span>`
                    + `<span style="color:#fde68a;white-space:nowrap">${SUB_ROOMS_ON ? 'A' + esc(c.arena || 1) + ' · ' : ''}${c.score || 0} poin</span></button>`;
            }).join('');
            list.querySelectorAll('[data-spec-id]').forEach(btn => {
                btn.onclick = () => { this.spectateTargetId = btn.getAttribute('data-spec-id'); this.renderSpectatorList(); };
            });
        }

        update(dt) {
            if (IS_SPECTATOR) { this.updateSpectator(dt); return; }

            // Player Movement Input
            let moveX = 0;
            let moveY = 0;

            if (this.keys['w'] || this.keys['arrowup']) moveY -= 1;
            if (this.keys['s'] || this.keys['arrowdown']) moveY += 1;
            if (this.keys['a'] || this.keys['arrowleft']) moveX -= 1;
            if (this.keys['d'] || this.keys['arrowright']) moveX += 1;

            if (this.touchInput.active) {
                moveX = this.touchInput.x;
                moveY = this.touchInput.y;
            }

            const len = Math.hypot(moveX, moveY);
            if (len > 0.05) {
                const normX = moveX / (len > 1 ? len : 1);
                const normY = moveY / (len > 1 ? len : 1);

                this.player.isSprinting = !!(this.keys['shift'] || this.keys['shiftleft']);
                const currentSpeed = this.player.speed * (this.player.isSprinting ? this.player.sprintMultiplier : 1);

                this.player.x += normX * currentSpeed;
                this.player.y += normY * currentSpeed;

                // 4-arah: down, left, right, up
                if (Math.abs(normX) > Math.abs(normY)) {
                    this.player.dir = normX > 0 ? 'right' : 'left';
                } else {
                    this.player.dir = normY > 0 ? 'down' : 'up';
                }

                this.player.isMoving = true;
                this.player.animFrame += dt * (this.player.isSprinting ? 12 : 8);
                this.broadcastMyPosition(false);

                // Footstep & dust
                if (Math.floor(this.player.animFrame) % 4 === 0) {
                    audioGame.playFootstep();
                    if (this.player.isSprinting && Math.random() < 0.35) {
                        this.particles.push({
                            x: this.player.x + (Math.random() - 0.5) * 8,
                            y: this.player.y + 2,
                            vx: -normX * 1.2,
                            vy: -normY * 0.5,
                            life: 0.7,
                            color: 'rgba(255, 255, 255, 0.45)',
                            size: 3
                        });
                    }
                }
            } else {
                const wasMoving = this.player.isMoving;
                this.player.isMoving = false;
                this.player.animFrame = 0;
                if (wasMoving) this.broadcastMyPosition(true);   // posisi akhir saat berhenti
            }

            // Clamping bounds
            this.player.x = Math.max(60, Math.min(this.worldWidth - 60, this.player.x));
            this.player.y = Math.max(280, Math.min(this.worldHeight - 80, this.player.y));

            // Jump Physics
            if (this.player.isJumping) {
                this.player.z += this.player.vz;
                this.player.vz -= 0.34;
                if (this.player.z <= 0) {
                    this.player.z = 0;
                    this.player.vz = 0;
                    this.player.isJumping = false;
                }
            }

            // Emote timer
            if (this.player.emoteTimer > 0) {
                this.player.emoteTimer--;
                if (this.player.emoteTimer <= 0) this.player.emote = null;
            }

            // Classmates AI Update
            this.updateClassmates(dt);

            // Particles Update
            for (let i = this.particles.length - 1; i >= 0; i--) {
                const p = this.particles[i];
                p.x += p.vx;
                p.y += p.vy;
                p.life -= dt * 1.5;
                if (p.life <= 0) this.particles.splice(i, 1);
            }

            // Check Station Proximity
            this.checkStationProximity();

            // Camera Smooth Follow
            const targetCamX = this.player.x - this.canvas.width / 2;
            const targetCamY = this.player.y - this.canvas.height / 2;
            this.camera.x += (targetCamX - this.camera.x) * 0.1;
            this.camera.y += (targetCamY - this.camera.y) * 0.1;

            this.camera.x = Math.max(0, Math.min(this.worldWidth - this.canvas.width, this.camera.x));
            this.camera.y = Math.max(0, Math.min(this.worldHeight - this.canvas.height, this.camera.y));
        }

        updateClassmates(dt) {
            this.classmates.forEach(npc => {
                const sp = this.netSmooth && this.netSmooth.sample(npc.id);
                if (sp) {
                    npc.x = sp.x; npc.y = sp.y;
                    if (sp.moving) npc.animFrame += dt * 8; else npc.animFrame = 0;
                    return;
                }
                if (npc.targetX !== undefined) {
                    const dx = npc.targetX - npc.x;
                    const dy = npc.targetY - npc.y;
                    const dist = Math.hypot(dx, dy);

                    if (dist > 1.5) {
                        npc.x += dx * Math.min(1, dt * 14);
                        npc.y += dy * Math.min(1, dt * 14);
                        npc.animFrame += dt * 8;
                    } else {
                        npc.animFrame = 0;
                    }
                }
            });
        }

        checkStationProximity() {
            let foundStation = null;
            const prompt = document.getElementById('proximityPrompt');
            const promptText = document.getElementById('proximityText');

            for (const st of this.stations) {
                const dist = Math.hypot(this.player.x - st.x, this.player.y - st.y);
                if (dist < 72) {
                    foundStation = st;
                    break;
                }
            }

            this.currentNearbyStation = foundStation;

            if (foundStation && !foundStation.isSolved && !this.activeQuizStation) {
                prompt?.classList.add('show');
                if (promptText) {
                    promptText.textContent = `Tekan [E] atau Ketuk untuk Masuk Pos Kuis #${foundStation.number}`;
                }
            } else {
                prompt?.classList.remove('show');
            }
        }

        /* ---------------- RENDER ENGINE ---------------- */
        render() {
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

            this.ctx.save();
            this.ctx.translate(-Math.round(this.camera.x), -Math.round(this.camera.y));

            // 1. Gambar Lapisan Tanah Dasar (Tiles)
            this.renderGround();

            // 2. Gambar Penanda Lantai Pos Kuis
            this.renderStationFloorMarkers();

            // 3. Kumpulkan semua entitas dengan kedalaman (Y-Sorting):
            // Props, Tiang Pos Kuis, Classmates, Player
            const renderQueue = [];

            // A. Props
            this.props.forEach(p => {
                renderQueue.push({
                    type: 'prop',
                    y: p.depthY || p.y,
                    data: p
                });
            });

            // B. Tiang Pos Kuis
            this.stations.forEach(st => {
                renderQueue.push({
                    type: 'station_post',
                    y: st.y,
                    data: st
                });
            });

            // C. Siswa Teman Sekelas (hanya arena yang sama bila Sub-Room aktif)
            this.classmates.forEach(npc => {
                if (!this.isSameArena(npc)) return;
                renderQueue.push({
                    type: 'character',
                    y: npc.y,
                    data: npc,
                    isPlayer: false
                });
            });

            // D. Player Murid (penonton guru tidak punya karakter)
            if (!IS_SPECTATOR) {
                renderQueue.push({
                    type: 'character',
                    y: this.player.y,
                    data: this.player,
                    isPlayer: true
                });
            }

            // Urutkan berdasarkan koordinat Y kaki agar tumpang tindih 2.5D sempurna
            renderQueue.sort((a, b) => a.y - b.y);

            // Gambar semua entitas secara berurutan
            renderQueue.forEach(item => {
                if (item.type === 'prop') this.renderProp(item.data);
                else if (item.type === 'station_post') this.renderStationPost(item.data);
                else if (item.type === 'character') this.renderCharacter(item.data, item.isPlayer);
            });

            // 4. Partikel debu
            this.renderParticles();

            this.ctx.restore();

            // 5. Minimap radar
            this.renderMinimap();
        }

        renderGround() {
            const startCol = Math.max(0, Math.floor(this.camera.x / this.tileSize));
            const endCol = Math.min(this.cols - 1, Math.ceil((this.camera.x + this.canvas.width) / this.tileSize));
            const startRow = Math.max(0, Math.floor(this.camera.y / this.tileSize));
            const endRow = Math.min(this.rows - 1, Math.ceil((this.camera.y + this.canvas.height) / this.tileSize));

            const isWaterTick = Math.floor(this.animTick * 2) % 2 === 1;

            for (let r = startRow; r <= endRow; r++) {
                for (let c = startCol; c <= endCol; c++) {
                    let tilePath = this.groundTiles[r][c];

                    // Ombak beranimasi halus untuk pantai
                    if (this.theme === 'taman_pantai') {
                        if (tilePath === 'tiles/laut_1.png' && isWaterTick) {
                            tilePath = 'tiles/laut_2.png';
                        } else if (tilePath === 'tiles/laut_dalam_1.png' && isWaterTick) {
                            tilePath = 'tiles/laut_dalam_2.png';
                        }
                    }

                    const img = this.getAsset(tilePath);
                    if (img) {
                        this.ctx.drawImage(img, c * this.tileSize, r * this.tileSize, this.tileSize, this.tileSize);
                    }
                }
            }

            // Lintasan lari hanya dirender untuk tema taman bermain
            if (this.theme === 'taman_bermain') {
                this.renderRunningTrack();
            }
        }

        renderRunningTrack() {
            // Lintasan lari dibuat dari tile lintasan yang rapi mengelilingi lapangan
            const trackH = this.getAsset('tiles/lintasan/lurus_horizontal.png');
            const trackV = this.getAsset('tiles/lintasan/lurus_vertikal.png');
            const trackNW = this.getAsset('tiles/lintasan/belokan_pusat_nw.png');
            const trackNE = this.getAsset('tiles/lintasan/belokan_pusat_ne.png');
            const trackSW = this.getAsset('tiles/lintasan/belokan_pusat_sw.png');
            const trackSE = this.getAsset('tiles/lintasan/belokan_pusat_se.png');
            const trackFinish = this.getAsset('tiles/lintasan/garis_finish.png');

            if (!trackH || !trackV) return;

            const X_LEFT = 240;
            const X_RIGHT = 1632;
            const Y_TOP = 240;
            const Y_BOT = 1152;

            // 1. Horizontal Atas (y = 240, tinggi 96 px): dari x = 384 sampai 1632
            for (let x = X_LEFT + 144; x < X_RIGHT; x += 48) {
                this.ctx.drawImage(trackH, x, Y_TOP, 48, 96);
            }

            // 2. Horizontal Bawah (y = 1200, tinggi 96 px): dari x = 384 sampai 1632
            for (let x = X_LEFT + 144; x < X_RIGHT; x += 48) {
                if (x === 1056 && trackFinish) {
                    this.ctx.drawImage(trackFinish, x, Y_BOT + 48, 48, 96);
                } else {
                    this.ctx.drawImage(trackH, x, Y_BOT + 48, 48, 96);
                }
            }

            // 3. Vertikal Kiri (x = 240, lebar 96 px): dari y = 384 sampai 1152
            for (let y = Y_TOP + 144; y < Y_BOT; y += 48) {
                this.ctx.drawImage(trackV, X_LEFT, y, 96, 48);
            }

            // 4. Vertikal Kanan (x = 1680, lebar 96 px): dari y = 384 sampai 1152
            for (let y = Y_TOP + 144; y < Y_BOT; y += 48) {
                this.ctx.drawImage(trackV, X_RIGHT + 48, y, 96, 48);
            }

            // 5. Belokan Sudut (144x144 px) yang saling mengunci rapat:
            // Top-Left: belokan_pusat_se di (240, 240)
            if (trackSE) this.ctx.drawImage(trackSE, X_LEFT, Y_TOP, 144, 144);

            // Top-Right: belokan_pusat_sw di (1632, 240)
            if (trackSW) this.ctx.drawImage(trackSW, X_RIGHT, Y_TOP, 144, 144);

            // Bottom-Left: belokan_pusat_ne di (240, 1152)
            if (trackNE) this.ctx.drawImage(trackNE, X_LEFT, Y_BOT, 144, 144);

            // Bottom-Right: belokan_pusat_nw di (1632, 1152)
            if (trackNW) this.ctx.drawImage(trackNW, X_RIGHT, Y_BOT, 144, 144);
        }

        renderStationFloorMarkers() {
            this.stations.forEach(st => {
                let markerPath = 'pos_kuis/penanda_lantai_idle.png';
                if (st.isSolved) {
                    markerPath = 'pos_kuis/penanda_lantai_done.png';
                } else if (st.index === this.player.solvedStations.size) {
                    markerPath = 'pos_kuis/penanda_lantai_active.png';
                }

                const img = this.getAsset(markerPath);
                if (img) {
                    // Ukuran marker lantai: 36x18 px di skala 1x = 108x54 px di 3x
                    this.ctx.drawImage(img, st.x - 54, st.y - 12, 108, 54);
                }
            });
        }

        renderStationPost(st) {
            let postPath = 'pos_kuis/pos_idle.png';
            if (st.isSolved) {
                postPath = 'pos_kuis/pos_done.png';
            } else if (st.index === this.player.solvedStations.size) {
                postPath = 'pos_kuis/pos_active.png';
            }

            const img = this.getAsset(postPath);
            if (img) {
                // Ukuran pos kuis: 34x50 px di 1x = 102x150 px di 3x
                const pw = 102;
                const ph = 150;
                this.ctx.drawImage(img, st.x - pw / 2, st.y - ph + 24, pw, ph);

                // Tulis nomor pos kuis (#1, #2, ...) di dalam papan persegi putih di tiang
                // Di gen_assets.py: papan putih di y: 27..34 (skala 1x) -> y: 81..102 (skala 3x)
                // Center papan putih: (st.y - ph + 24) + 91.5 = st.y - 150 + 24 + 91.5 = st.y - 34.5 px
                const signboardY = st.y - 35;

                this.ctx.fillStyle = st.isSolved ? '#15803d' : '#1e3a8a';
                this.ctx.font = 'bold 12px "Fredoka", sans-serif';
                this.ctx.textAlign = 'center';
                this.ctx.textBaseline = 'middle';
                this.ctx.fillText(st.isSolved ? '✓' : `#${st.number}`, st.x, signboardY);
            }

            // Bintang berputar di atas pos aktif (4 frames)
            if (st.index === this.player.solvedStations.size && !st.isSolved) {
                const starFrame = (Math.floor(this.animTick * 6) % 4) + 1;
                const starImg = this.getAsset(`item/bintang_${starFrame}.png`);
                if (starImg) {
                    const bob = Math.sin(this.animTick * 4) * 6;
                    this.ctx.drawImage(starImg, st.x - 24, st.y - 170 + bob, 48, 48);
                }
            }
        }

        renderProp(p) {
            let assetPath = null;

            // 1. Tema Taman Bermain
            if (p.type === 'fountain') {
                const f = (Math.floor(this.animTick * 4) % 2) + 1;
                assetPath = `props/air_mancur_${f}.png`;
            } else if (p.type === 'flag') {
                const f = (Math.floor(this.animTick * 3) % 2) + 1;
                assetPath = `props/bendera_${f}.png`;
            } else if (p.type === 'swing' || p.type === 'ayunan') assetPath = 'props/ayunan.png';
            else if (p.type === 'slide') assetPath = 'props/perosotan.png';
            else if (p.type === 'pond') assetPath = 'props/kolam.png';
            else if (p.type === 'picnic') assetPath = 'props/meja_piknik.png';
            else if (p.type === 'lamp') assetPath = 'props/lampu_taman_nyala.png';
            else if (p.type === 'bench_h') assetPath = 'props/bangku_horizontal.png';
            else if (p.type === 'bench_v') assetPath = 'props/bangku_vertikal.png';
            else if (p.type === 'trash') assetPath = 'props/tempat_sampah.png';
            else if (p.type === 'sign') assetPath = 'props/papan_kayu.png';
            else if (p.type === 'tree_big') assetPath = 'props/pohon_besar.png';
            else if (p.type === 'tree_autumn') assetPath = 'props/pohon_besar_musim_gugur.png';
            else if (p.type === 'tree_round') assetPath = 'props/pohon_bulat.png';
            else if (p.type === 'tree_pine') assetPath = 'props/pohon_cemara.png';
            else if (p.type === 'bush_flower') assetPath = 'props/semak_bunga.png';
            else if (p.type === 'flower_patch') assetPath = 'props/petak_bunga.png';
            else if (p.type === 'rock_big') assetPath = 'props/batu_besar.png';
            else if (p.type === 'rock_small') assetPath = 'props/batu_kecil.png';

            // 2. Tema Pantai Tropis
            else if (p.type === 'palm') assetPath = 'props/pohon_kelapa.png';
            else if (p.type === 'palm_bent') assetPath = 'props/pohon_kelapa_miring.png';
            else if (p.type === 'umbrella_red') assetPath = 'props/payung_pantai_merah.png';
            else if (p.type === 'umbrella_blue') assetPath = 'props/payung_pantai_biru.png';
            else if (p.type === 'chair') assetPath = 'props/kursi_pantai.png';
            else if (p.type === 'chair_orange') assetPath = 'props/kursi_pantai_oranye.png';
            else if (p.type === 'sandcastle') assetPath = 'props/istana_pasir.png';
            else if (p.type === 'towel_yellow') assetPath = 'props/handuk_kuning.png';
            else if (p.type === 'towel_pink') assetPath = 'props/handuk_pink.png';
            else if (p.type === 'beach_ball') assetPath = 'props/bola_pantai.png';
            else if (p.type === 'kiosk') assetPath = 'props/kios_es_kelapa.png';
            else if (p.type === 'lifeguard') assetPath = 'props/menara_penjaga_pantai.png';
            else if (p.type === 'surfboard') assetPath = 'props/papan_selancar.png';
            else if (p.type === 'surfboard_red') assetPath = 'props/papan_selancar_merah.png';
            else if (p.type === 'boat') assetPath = 'props/perahu.png';
            else if (p.type === 'lifering') assetPath = 'props/pelampung.png';
            else if (p.type === 'campfire') {
                const f = (Math.floor(this.animTick * 4) % 2) + 1;
                assetPath = `props/api_unggun_${f}.png`;
            } else if (p.type === 'chest') assetPath = 'props/peti_harta.png';
            else if (p.type === 'bucket') assetPath = 'props/ember_sekop.png';
            else if (p.type === 'reef') assetPath = 'props/batu_karang.png';
            else if (p.type === 'starfish') assetPath = 'props/bintang_laut.png';
            else if (p.type === 'seashell') assetPath = 'props/kerang.png';
            else if (p.type === 'crab') {
                const f = (Math.floor(this.animTick * 3) % 2) + 1;
                assetPath = `props/kepiting_${f}.png`;
            }

            // 3. Tema Lingkungan Sekolah
            else if (p.type === 'school_flag') {
                const f = (Math.floor(this.animTick * 3) % 2) + 1;
                assetPath = `props/tiang_bendera_${f}.png`;
            } else if (p.type === 'hoop') assetPath = 'props/ring_basket.png';
            else if (p.type === 'basketball') assetPath = 'props/bola_basket.png';
            else if (p.type === 'soccerball') assetPath = 'props/bola_sepak.png';
            else if (p.type === 'mading') assetPath = 'props/mading.png';
            else if (p.type === 'whiteboard') assetPath = 'props/papan_tulis.png';
            else if (p.type === 'desk') assetPath = 'props/meja_kursi_siswa.png';
            else if (p.type === 'bookshelf') assetPath = 'props/rak_buku.png';
            else if (p.type === 'locker') assetPath = 'props/loker.png';
            else if (p.type === 'canteen_cart') assetPath = 'props/gerobak_kantin.png';
            else if (p.type === 'trash_3') assetPath = 'props/tempat_sampah_3_jenis.png';
            else if (p.type === 'bike') assetPath = 'props/sepeda.png';
            else if (p.type === 'plant_pot') assetPath = 'props/pot_tanaman.png';

            if (assetPath) {
                const img = this.getAsset(assetPath);
                if (img) {
                    this.ctx.drawImage(img, p.x - p.w / 2, p.y - p.h, p.w, p.h);
                }
            }
        }

        renderCharacter(char, isPlayer = false) {
            let charImg = this.getAsset(`karakter/${char.character}.png`);
            if (!charImg && char.character) {
                if (char.character.startsWith('pantai_')) {
                    charImg = this.getAsset(`karakter/${char.character.replace('pantai_', 'santai_')}.png`);
                } else if (char.character.startsWith('santai_')) {
                    charImg = this.getAsset(`karakter/${char.character.replace('santai_', 'pantai_')}.png`);
                }
            }
            if (!charImg) {
                // Defensive fallback: coba karakter default sesuai tema aktif
                if (this.theme === 'taman_pantai') {
                    charImg = this.getAsset('karakter/santai_putra_1.png') || this.getAsset('karakter/pantai_putra_1.png');
                } else if (this.theme === 'taman_sekolah') {
                    charImg = this.getAsset('karakter/olahraga_putra.png');
                } else {
                    charImg = this.getAsset('karakter/siswa_putra_1.png');
                }
            }
            const shadowImg = this.getAsset('karakter/bayangan.png');

            const fw = 48; // 16 * 3
            const fh = 72; // 24 * 3

            // Direction Row index: down: 0, left: 1, right: 2, up: 3
            const dirMap = { 'down': 0, 'left': 1, 'right': 2, 'up': 3 };
            const row = dirMap[char.dir] ?? 0;

            // Frame Column: cycling when moving, column 0 when idle
            const col = char.isMoving ? (Math.floor(char.animFrame) % 4) : 0;

            // 1. Gambar bayangan di tanah (tetap di char.y saat lompat)
            if (shadowImg) {
                this.ctx.drawImage(shadowImg, char.x - fw / 2, char.y - 18, fw, 24);
            }

            // 2. Gambar tubuh karakter (bergeser ke atas sesuai char.z saat loncat)
            if (charImg) {
                this.ctx.drawImage(
                    charImg,
                    col * fw, row * fh, fw, fh,
                    char.x - fw / 2, char.y - fh - (char.z || 0), fw, fh
                );
            }

            // 3. Label Nama Karakter
            const nameY = char.y - fh - (char.z || 0) - 8;
            this.ctx.fillStyle = isPlayer ? 'rgba(59, 130, 246, 0.95)' : 'rgba(15, 23, 42, 0.8)';
            this.ctx.beginPath();
            const textWidth = this.ctx.measureText(char.name).width;
            this.ctx.roundRect(char.x - textWidth / 2 - 8, nameY - 14, textWidth + 16, 18, 9);
            this.ctx.fill();

            this.ctx.fillStyle = '#ffffff';
            this.ctx.font = 'bold 11px "Plus Jakarta Sans", sans-serif';
            this.ctx.textAlign = 'center';
            this.ctx.textBaseline = 'middle';
            this.ctx.fillText(char.name, char.x, nameY - 5);

            // 4. Balon Emotikon (menggunakan file PNG transparan)
            if (char.emote) {
                const emoteImg = this.getAsset(`emote/emote_${char.emote}.png`);
                if (emoteImg) {
                    const bob = Math.sin(this.animTick * 5) * 4;
                    // Ukuran balon emote: 22x24 di 1x = 66x72 di 3x
                    this.ctx.drawImage(emoteImg, char.x - 33, nameY - 74 + bob, 66, 72);
                }
            }
        }

        renderParticles() {
            this.particles.forEach(p => {
                this.ctx.fillStyle = p.color;
                this.ctx.beginPath();
                this.ctx.arc(p.x, p.y, p.size * p.life, 0, Math.PI * 2);
                this.ctx.fill();
            });
        }

        renderMinimap() {
            const mc = this.minimapCtx;
            const mw = this.minimapCanvas.width;
            const mh = this.minimapCanvas.height;

            mc.clearRect(0, 0, mw, mh);

            if (this.theme === 'taman_pantai') {
                // Laut atas
                mc.fillStyle = '#2563eb';
                mc.fillRect(0, 0, mw, mh * 0.28);
                // Pasir pantai
                mc.fillStyle = '#d97706';
                mc.fillRect(0, mh * 0.28, mw, mh * 0.72);
                // Dermaga kayu
                mc.fillStyle = '#78350f';
                mc.fillRect(mw * 0.44, mh * 0.08, mw * 0.08, mh * 0.26);
            } else if (this.theme === 'taman_sekolah') {
                // Paving halaman sekolah
                mc.fillStyle = '#64748b';
                mc.fillRect(0, 0, mw, mh);
                // Gedung sekolah atas (Atap genteng)
                mc.fillStyle = '#b91c1c';
                mc.fillRect(0, 0, mw, mh * 0.18);
                // Koridor teras
                mc.fillStyle = '#fed7aa';
                mc.fillRect(0, mh * 0.18, mw, mh * 0.1);
                // Lapangan semen
                mc.fillStyle = '#475569';
                mc.fillRect(mw * 0.2, mh * 0.45, mw * 0.6, mh * 0.45);
            } else {
                // Background rumput taman
                mc.fillStyle = '#2f6b3a';
                mc.fillRect(0, 0, mw, mh);

                // Lintasan lari
                mc.strokeStyle = '#b04b36';
                mc.lineWidth = 3;
                mc.strokeRect(mw * 0.12, mh * 0.2, mw * 0.76, mh * 0.65);

                // Plaza tengah
                mc.fillStyle = '#9298ad';
                mc.fillRect(mw * 0.38, mh * 0.38, mw * 0.24, mh * 0.24);
            }

            // Pos Kuis blips
            this.stations.forEach(st => {
                const sx = (st.x / this.worldWidth) * mw;
                const sy = (st.y / this.worldHeight) * mh;

                mc.fillStyle = st.isSolved ? '#4cb862' : '#f2c94c';
                mc.beginPath();
                mc.arc(sx, sy, 3, 0, Math.PI * 2);
                mc.fill();
            });

            // Player blip
            const px = (this.player.x / this.worldWidth) * mw;
            const py = (this.player.y / this.worldHeight) * mh;

            mc.fillStyle = '#4f90d9';
            mc.beginPath();
            mc.arc(px, py, 4, 0, Math.PI * 2);
            mc.fill();
            mc.strokeStyle = '#ffffff';
            mc.lineWidth = 1.5;
            mc.stroke();
        }
    }

    // Trigger emotikon global untuk toolbar HUD
    function triggerPlayerEmote(emoteKey) {
        if (window.gamePlayground) {
            window.gamePlayground.triggerEmote(emoteKey);
        }
    }
</script>
