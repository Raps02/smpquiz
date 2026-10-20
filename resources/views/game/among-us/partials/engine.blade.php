<script>
/**
 * 2D Canvas Game Engine: Among Us "The Skeld"
 * Authentic map textures using real Among Us assets.
 * Mobile-First, Pure Vanilla JS, High Performance.
 */
class AmongUsEngine {
    constructor() {
        this.canvas = document.getElementById('gameCanvas');
        this.ctx = this.canvas.getContext('2d');
        this.miniCanvas = document.getElementById('miniMapCanvas');
        this.miniCtx = this.miniCanvas.getContext('2d');

        // Asset URLs for authentic textures
        this.assetUrls = {
            map: "{{ asset('assets/amongus/Maps/TheSkeld_FullMap_3200.webp') }}",
            mapPng: "{{ asset('assets/amongus/Maps/TheSkeld_FullMap_3200.png') }}",
            miniMap: "{{ asset('assets/amongus/Gui/map-sharedassets0.assets-125.png') }}",
            stars: "{{ asset('assets/amongus/Background/Stars-sharedassets0.assets-56.png') }}",
            emergencyBtn: "{{ asset('assets/amongus/Tasks/Emergency-sharedassets0.assets-181.png') }}",
            wiresTask: "{{ asset('assets/amongus/Tasks/WiresPanel-sharedassets0.assets-174.png') }}"
        };

        this.images = {};
        this.imagesLoaded = false;
        this.collisionMask = null;

        // Color Palette Definitions (10 Classic Colors)
        this.colors = {
            red: { name: 'Merah', main: '#c51111', shadow: '#7a0838', highlight: '#f87171' },
            cyan: { name: 'Cyan', main: '#38fedc', shadow: '#24a8be', highlight: '#a5f3fc' },
            yellow: { name: 'Kuning', main: '#f5f557', shadow: '#c28700', highlight: '#fef08a' },
            green: { name: 'Hijau', main: '#117f2d', shadow: '#0a4d1a', highlight: '#86efac' },
            blue: { name: 'Biru', main: '#132ed1', shadow: '#09158e', highlight: '#93c5fd' },
            pink: { name: 'Pink', main: '#ed54ba', shadow: '#ab2bad', highlight: '#fbcfe8' },
            purple: { name: 'Ungu', main: '#6b2fbc', shadow: '#3b177c', highlight: '#d8b4fe' },
            orange: { name: 'Oranye', main: '#f07d0d', shadow: '#b04600', highlight: '#fed7aa' },
            black: { name: 'Hitam', main: '#3f474e', shadow: '#1e1f26', highlight: '#94a3b8' },
            white: { name: 'Putih', main: '#d6e0f0', shadow: '#8394bf', highlight: '#ffffff' }
        };

        this.selectedColorKey = 'red';

        // Map Dimension Bounds (Exact 3200x1791 The Skeld authentic resolution)
        this.mapWidth = 3200;
        this.mapHeight = 1791;

        // 14 Authentic Rooms of The Skeld (Calibrated exactly to map floor dimensions)
        this.rooms = [
            { id: 'cafeteria', name: 'Kafetaria (Cafeteria)', x: 1500, y: 160, w: 600, h: 500, isOctagon: true },
            { id: 'weapons', name: 'Ruang Senjata (Weapons)', x: 2360, y: 220, w: 240, h: 205, isWeapons: true },
            { id: 'o2', name: 'Ruang Oksigen (O2)', x: 2160, y: 540, w: 180, h: 170 },
            { id: 'navigation', name: 'Ruang Navigasi (Navigation)', x: 2800, y: 610, w: 280, h: 240, isNavigation: true },
            { id: 'shields', name: 'Ruang Perisai (Shields)', x: 2360, y: 1100, w: 240, h: 210 },
            { id: 'comms', name: 'Ruang Komunikasi (Comms)', x: 1970, y: 1340, w: 200, h: 140 },
            { id: 'storage', name: 'Gudang Utama (Storage)', x: 1560, y: 1080, w: 370, h: 370 },
            { id: 'admin', name: 'Ruang Admin (Admin)', x: 2000, y: 880, w: 270, h: 260 },
            { id: 'electrical', name: 'Ruang Kelistrikan (Electrical)', x: 1200, y: 890, w: 280, h: 330 },
            { id: 'lower_engine', name: 'Mesin Bawah (Lower Engine)', x: 580, y: 1040, w: 260, h: 270 },
            { id: 'upper_engine', name: 'Mesin Atas (Upper Engine)', x: 580, y: 270, w: 260, h: 270 },
            { id: 'reactor', name: 'Ruang Reaktor (Reactor)', x: 290, y: 620, w: 180, h: 310 },
            { id: 'security', name: 'Ruang Keamanan (Security)', x: 900, y: 710, w: 160, h: 180 },
            { id: 'medbay', name: 'Klinik Medis (MedBay)', x: 1160, y: 450, w: 200, h: 250 }
        ];

        // Authentic Corridors Connecting all 14 Rooms with seamless doorway channels
        this.corridors = [
            // 1. Cafeteria East to Weapons (Height 135px covers y=310 to y=445 seamlessly!)
            { x: 2040, y: 310, w: 340, h: 135, name: 'Koridor Kafetaria - Senjata' },
            // 2. Weapons down to Navigation / O2 junction
            { x: 2420, y: 380, w: 120, h: 280, name: 'Koridor Senjata - Navigasi' },
            // 3. O2 entrance doorway
            { x: 2320, y: 590, w: 140, h: 100, name: 'Pintu Masuk O2' },
            // 4. Navigation hallway
            { x: 2520, y: 690, w: 300, h: 80, name: 'Koridor Navigasi' },
            // 5. Junction South to Shields (maintains 175px solid wall barrier to Admin)
            { x: 2445, y: 650, w: 110, h: 470, name: 'Koridor Navigasi - Perisai' },
            // 6. Shields West to Communications
            { x: 2140, y: 1180, w: 240, h: 140, name: 'Koridor Perisai - Komunikasi' },
            // 7. Storage South-East to Communications
            { x: 1900, y: 1340, w: 90, h: 100, name: 'Koridor Gudang - Komunikasi' },
            // 8. Cafeteria South to Storage (Central Main Hallway)
            { x: 1720, y: 640, w: 120, h: 460, name: 'Koridor Utama Tengah' },
            // 9. Admin Entrance Doorway (from Central Hallway on the left)
            { x: 1820, y: 880, w: 200, h: 80, name: 'Pintu Masuk Admin' },
            // 10. Storage West to Electrical
            { x: 1450, y: 1180, w: 130, h: 100, name: 'Koridor Gudang - Kelistrikan' },
            // 11. Electrical West to Lower Engine
            { x: 820, y: 1180, w: 400, h: 100, name: 'Koridor Kelistrikan - Mesin Bawah' },
            // 12. Western Security Vertical Hallway
            { x: 710, y: 520, w: 100, h: 540, name: 'Koridor Barat (Reaktor / Keamanan)' },
            // 13. Western Hallway into Reactor (Top & Bottom Doors)
            { x: 450, y: 580, w: 280, h: 80, name: 'Pintu Masuk Reaktor Atas' },
            { x: 450, y: 910, w: 280, h: 80, name: 'Pintu Masuk Reaktor Bawah' },
            // 14. Western Hallway into Security
            { x: 780, y: 720, w: 140, h: 80, name: 'Pintu Masuk Keamanan' },
            // 15. Upper Engine East to Cafeteria (reaches x=1570 into Cafeteria)
            { x: 820, y: 330, w: 750, h: 100, name: 'Koridor Mesin Atas - Kafetaria' },
            // 16. MedBay Entrance Doorway (South from Top Hallway)
            { x: 1200, y: 400, w: 100, h: 80, name: 'Pintu Masuk MedBay' }
        ];

        // Static Table Obstacles and Solid Machinery (Fair radius clearance)
        this.obstacles = [
            // Cafeteria Center Emergency Table
            { x: 1800, y: 410, radius: 64, label: 'EMERGENCY' },
            // Cafeteria 4 Dining Tables
            { x: 1635, y: 230, radius: 46 },
            { x: 1965, y: 230, radius: 46 },
            { x: 1635, y: 585, radius: 46 },
            { x: 1965, y: 585, radius: 46 },
            // Admin Center Green Table
            { x: 2135, y: 1040, radius: 55 },
            // Storage Center Crates
            { x: 1750, y: 1260, radius: 60 },
            // Reactor Core
            { x: 360, y: 780, radius: 50 },
            // Upper & Lower Engine Turbines
            { x: 620, y: 330, radius: 38 },
            { x: 620, y: 1100, radius: 38 }
        ];

        // Player State: Spawns right in front of Emergency Meeting Table in Cafeteria!
        this.player = {
            x: 1800,
            y: 535, // Standing safely in Cafeteria
            radius: 20,
            speed: 260,
            vx: 0,
            vy: 0,
            facingRight: true,
            isMoving: false,
            walkCycle: 0,
            name: (typeof CURRENT_PLAYER_NAME !== 'undefined' && CURRENT_PLAYER_NAME) ? CURRENT_PLAYER_NAME : 'Siswa'
        };

        // Camera smoothly follows player
        this.camera = { x: this.player.x, y: this.player.y };

        // Wall Colliders (The Skeld Ship Boundaries)
        this.walls = (typeof window.SKELD_WALLS !== 'undefined' && Array.isArray(window.SKELD_WALLS)) ? [...window.SKELD_WALLS] : [];

        // Tasks Setup
        this.tasks = [];
        this.setupTasks();

        this.activeConsole = null;
        this.currentQuestionIdx = -1;
        this.totalScore = 0;
        this.taskAutoCloseTimer = null;

        // Multiplayer & Projector Raid Battle State (gamerulesspesifik.md)
        this.bossHp = 100;
        this.participants = [];
        this.otherCrewmates = new Map();
        this.lastMoveBroadcast = 0;
        this.recentAttacks = [];
        this.isHost = typeof IS_HOST !== 'undefined' ? IS_HOST : false;
        this.isProjectorRaidVisible = this.isHost;

        // Sabotage System
        this.sabotageActive = false;
        this.sabotageTimeLeft = 45;
        this.sabotageTimerId = null;

        // Emergency Meeting System
        this.emergencyMeetingActive = false;
        this.emergencyTimerId = null;
        this.emergencyTimeLeft = 25;

        // Input Tracking
        this.keys = {};
        this.virtualInput = { up: false, down: false, left: false, right: false };
        this.analogInput = { x: 0, y: 0 };

        this.lastTime = performance.now();
        this.stepAudioTimer = 0;

        // Preload All Texture Assets
        this.preloadTextures(() => {
            this.imagesLoaded = true;
            this.resize();
            this.renderColorPalette();
            this.updateHUD();
            this.startRealtimeSync();
            requestAnimationFrame((t) => this.loop(t));
        });

        this.initEventListeners();
    }

    preloadTextures(onComplete) {
        let loaded = 0;
        const keys = Object.keys(this.assetUrls);
        const total = keys.length;

        keys.forEach(k => {
            const img = new Image();
            img.src = this.assetUrls[k];
            img.onload = () => {
                this.images[k] = img;
                if (k === 'mapPng') {
                    this.buildCollisionMask(img);
                }
                loaded++;
                if (loaded >= total) {
                    onComplete();
                }
            };
            img.onerror = () => {
                console.warn(`Failed to load texture: ${k}`);
                loaded++;
                if (loaded >= total) {
                    onComplete();
                }
            };
        });
    }

    buildCollisionMask(img) {
        try {
            const off = document.createElement('canvas');
            off.width = 800;
            off.height = 448;
            const octx = off.getContext('2d', { willReadFrequently: true });
            octx.drawImage(img, 0, 0, 800, 448);
            const data = octx.getImageData(0, 0, 800, 448).data;
            this.collisionMask = new Uint8Array(800 * 448);
            for (let i = 0; i < 800 * 448; i++) {
                this.collisionMask[i] = data[i * 4 + 3] > 40 ? 1 : 0;
            }
        } catch (e) {
            console.warn('Collision mask generation skipped:', e);
            this.collisionMask = null;
        }
    }

    setupTasks() {
        const rawQuestions = (typeof QUESTIONS !== 'undefined' && Array.isArray(QUESTIONS) && QUESTIONS.length > 0)
            ? QUESTIONS
            : [
                {
                    nomor: 1,
                    pertanyaan: 'Hasil dari (-12) + 7 × (-3) adalah...',
                    pilihan: [
                        { kode: 'A', teks: '-33', benar: true, penjelasan: 'Tepat sekali! Perkalian dihitung terlebih dahulu: 7 × (-3) = -21, lalu (-12) + (-21) = -33.' },
                        { kode: 'B', teks: '-9', benar: false, penjelasan: 'Kurang tepat. Selesaikan perkalian terlebih dahulu.' },
                        { kode: 'C', teks: '9', benar: false, penjelasan: 'Belum tepat. Positif dikali negatif bernilai negatif.' },
                        { kode: 'D', teks: '33', benar: false, penjelasan: 'Kurang tepat. Perhatikan tanda minus.' }
                    ]
                },
                {
                    nomor: 2,
                    pertanyaan: 'Hukum Newton I menyatakan bahwa suatu benda akan tetap diam atau bergerak lurus beraturan jika...',
                    pilihan: [
                        { kode: 'A', teks: 'Resultan gaya sama dengan nol', benar: true, penjelasan: 'Tepat sekali! Ini adalah hukum kelembaman (∑F = 0).' },
                        { kode: 'B', teks: 'Diberi gaya gesek konstan', benar: false, penjelasan: 'Kurang tepat. Gaya gesek justru mengubah kecepatan.' },
                        { kode: 'C', teks: 'Massa benda menjadi nol', benar: false, penjelasan: 'Kurang tepat. Setiap materi memiliki massa.' },
                        { kode: 'D', teks: 'Kecepatan benda bertambah', benar: false, penjelasan: 'Kurang tepat. Kecepatan berubah jika ada resultan gaya.' }
                    ]
                },
                {
                    nomor: 3,
                    pertanyaan: 'Organ tubuh yang bertugas memompa darah beroksigen ke seluruh tubuh adalah...',
                    pilihan: [
                        { kode: 'A', teks: 'Paru-paru', benar: false, penjelasan: 'Kurang tepat. Paru-paru untuk pertukaran gas O2 & CO2.' },
                        { kode: 'B', teks: 'Jantung', benar: true, penjelasan: 'Tepat sekali! Jantung memompa darah melalui pembuluh darah.' },
                        { kode: 'C', teks: 'Hati', benar: false, penjelasan: 'Belum tepat. Hati menawarkan racun.' },
                        { kode: 'D', teks: 'Ginjal', benar: false, penjelasan: 'Kurang tepat. Ginjal menyaring darah.' }
                    ]
                },
                {
                    nomor: 4,
                    pertanyaan: 'Planet terbesar di dalam tata surya kita adalah...',
                    pilihan: [
                        { kode: 'A', teks: 'Bumi', benar: false, penjelasan: 'Bumi adalah planet terestrial ke-5.' },
                        { kode: 'B', teks: 'Saturnus', benar: false, penjelasan: 'Saturnus terbesar kedua dengan cincin indah.' },
                        { kode: 'C', teks: 'Jupiter', benar: true, penjelasan: 'Tepat sekali! Jupiter memiliki volume lebih dari 1.300 kali Bumi.' },
                        { kode: 'D', teks: 'Mars', benar: false, penjelasan: 'Mars lebih kecil daripada Bumi.' }
                    ]
                },
                {
                    nomor: 5,
                    pertanyaan: 'Sila ke-3 Pancasila yang dilambangkan dengan pohon beringin berbunyi...',
                    pilihan: [
                        { kode: 'A', teks: 'Persatuan Indonesia', benar: true, penjelasan: 'Tepat sekali! Sila ke-3 adalah Persatuan Indonesia.' },
                        { kode: 'B', teks: 'Ketuhanan Yang Maha Esa', benar: false, penjelasan: 'Ini adalah bunyi sila ke-1.' },
                        { kode: 'C', teks: 'Kemanusiaan yang adil dan beradab', benar: false, penjelasan: 'Ini adalah bunyi sila ke-2.' },
                        { kode: 'D', teks: 'Keadilan sosial bagi seluruh rakyat Indonesia', benar: false, penjelasan: 'Ini adalah bunyi sila ke-5.' }
                    ]
                }
            ];

        // 14 Authentic room stations matching real The Skeld locations
        const stations = [
            { roomId: 'cafeteria', roomName: 'Kafetaria (Cafeteria)', name: 'Tombol Meja Darurat', x: 1800, y: 395, icon: '🚨' },
            { roomId: 'medbay', roomName: 'Klinik Medis (MedBay)', name: 'Scanner MedScan', x: 1260, y: 670, icon: '🩺' },
            { roomId: 'electrical', roomName: 'Ruang Kelistrikan (Electrical)', name: 'Panel Kabel Warna', x: 1260, y: 930, icon: '⚡' },
            { roomId: 'weapons', roomName: 'Ruang Senjata (Weapons)', name: 'Konsol Meriam Laser', x: 2490, y: 310, icon: '🎯' },
            { roomId: 'navigation', roomName: 'Ruang Navigasi (Navigation)', name: 'Navigasi Kapal', x: 2960, y: 730, icon: '🧭' },
            { roomId: 'o2', roomName: 'Ruang Oksigen (O2)', name: 'Pembersih Filter Oksigen', x: 2280, y: 640, icon: '🌱' },
            { roomId: 'shields', roomName: 'Ruang Perisai (Shields)', name: 'Perisai Pertahanan', x: 2520, y: 1220, icon: '🛡️' },
            { roomId: 'comms', roomName: 'Ruang Komunikasi (Comms)', name: 'Komunikasi Radio', x: 2050, y: 1410, icon: '📻' },
            { roomId: 'storage', roomName: 'Gudang Utama (Storage)', name: 'Saluran Sampah & Bensin', x: 1640, y: 1400, icon: '📦' },
            { roomId: 'admin', roomName: 'Ruang Admin (Admin)', name: 'Swipe Card Terminal', x: 2160, y: 985, icon: '💳' },
            { roomId: 'lower_engine', roomName: 'Mesin Bawah (Lower Engine)', name: 'Kalibrasi Poros Mesin', x: 620, y: 1220, icon: '⚙️' },
            { roomId: 'reactor', roomName: 'Ruang Reaktor (Reactor)', name: 'Reaktor Inti Manifold', x: 420, y: 780, icon: '☢️' },
            { roomId: 'security', roomName: 'Ruang Keamanan (Security)', name: 'Kamera Keamanan', x: 950, y: 750, icon: '📹' },
            { roomId: 'upper_engine', roomName: 'Mesin Atas (Upper Engine)', name: 'Kalibrasi Turbin Atas', x: 620, y: 450, icon: '🔧' }
        ];

        this.tasks = rawQuestions.map((q, idx) => {
            const st = stations[idx % stations.length];
            return {
                id: `task_${idx + 1}`,
                idx: idx,
                roomId: st.roomId,
                roomName: st.roomName,
                title: st.name,
                x: st.x,
                y: st.y,
                icon: st.icon,
                completed: false,
                question: q
            };
        });
    }

    resize() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }

    initEventListeners() {
        window.addEventListener('resize', () => this.resize());

        // Keyboard listeners
        window.addEventListener('keydown', (e) => {
            this.keys[e.key.toLowerCase()] = true;
            if (e.key === ' ' || e.key.toLowerCase() === 'e') {
                if (this.activeConsole && !this.isModalOpen()) {
                    e.preventDefault();
                    this.openTaskModal(this.activeConsole);
                }
            }
            if (e.key.toLowerCase() === 'm') {
                this.toggleMiniMap();
            }
        });

        window.addEventListener('keyup', (e) => {
            this.keys[e.key.toLowerCase()] = false;
        });

        // Virtual Analog Joystick Touch & Mouse Listeners
        const analogBase = document.getElementById('analogBase');
        const analogKnob = document.getElementById('analogKnob');

        if (analogBase && analogKnob) {
            let activeTouchId = null;
            let isDragging = false;
            const maxRadius = 42; // maximum displacement radius in pixels

            const updateKnobPosition = (clientX, clientY) => {
                const rect = analogBase.getBoundingClientRect();
                const centerX = rect.left + rect.width / 2;
                const centerY = rect.top + rect.height / 2;
                const deltaX = clientX - centerX;
                const deltaY = clientY - centerY;
                const distance = Math.hypot(deltaX, deltaY);

                if (distance === 0) {
                    analogKnob.style.transform = 'translate(0px, 0px)';
                    this.analogInput = { x: 0, y: 0 };
                    this.virtualInput = { up: false, down: false, left: false, right: false };
                    return;
                }

                const clampedDistance = Math.min(distance, maxRadius);
                const normX = deltaX / distance;
                const normY = deltaY / distance;
                const knobX = normX * clampedDistance;
                const knobY = normY * clampedDistance;

                analogKnob.style.transform = `translate(${knobX}px, ${knobY}px)`;

                const intensity = clampedDistance / maxRadius;
                this.analogInput = {
                    x: normX * intensity,
                    y: normY * intensity
                };

                // Directional virtual input compatibility
                this.virtualInput.left = normX < -0.3;
                this.virtualInput.right = normX > 0.3;
                this.virtualInput.up = normY < -0.3;
                this.virtualInput.down = normY > 0.3;

                window.auAudio.init();
            };

            const resetKnob = () => {
                analogKnob.style.transform = 'translate(0px, 0px)';
                analogBase.classList.remove('active');
                this.analogInput = { x: 0, y: 0 };
                this.virtualInput = { up: false, down: false, left: false, right: false };
                activeTouchId = null;
                isDragging = false;
            };

            // Multi-touch tracking using touch.identifier
            analogBase.addEventListener('touchstart', (e) => {
                e.preventDefault();
                if (activeTouchId !== null) return;
                const touch = e.changedTouches[0];
                activeTouchId = touch.identifier;
                analogBase.classList.add('active');
                updateKnobPosition(touch.clientX, touch.clientY);
            }, { passive: false });

            window.addEventListener('touchmove', (e) => {
                if (activeTouchId === null) return;
                for (let i = 0; i < e.changedTouches.length; i++) {
                    const touch = e.changedTouches[i];
                    if (touch.identifier === activeTouchId) {
                        e.preventDefault();
                        updateKnobPosition(touch.clientX, touch.clientY);
                        break;
                    }
                }
            }, { passive: false });

            const onTouchEnd = (e) => {
                if (activeTouchId === null) return;
                for (let i = 0; i < e.changedTouches.length; i++) {
                    const touch = e.changedTouches[i];
                    if (touch.identifier === activeTouchId) {
                        resetKnob();
                        break;
                    }
                }
            };

            window.addEventListener('touchend', onTouchEnd, { passive: false });
            window.addEventListener('touchcancel', onTouchEnd, { passive: false });

            // Mouse event listeners for testing on desktop
            analogBase.addEventListener('mousedown', (e) => {
                e.preventDefault();
                isDragging = true;
                analogBase.classList.add('active');
                updateKnobPosition(e.clientX, e.clientY);
            });

            window.addEventListener('mousemove', (e) => {
                if (!isDragging) return;
                updateKnobPosition(e.clientX, e.clientY);
            });

            window.addEventListener('mouseup', () => {
                if (isDragging) resetKnob();
            });

            analogBase.addEventListener('contextmenu', (e) => e.preventDefault());
        }

        // Fallback D-Pad Touch Listeners (if any legacy buttons exist)
        const bindDpad = (btnId, dir) => {
            const btn = document.getElementById(btnId);
            if (!btn) return;
            const start = (e) => {
                e.preventDefault();
                this.virtualInput[dir] = true;
                btn.classList.add('pressed');
                window.auAudio.init();
            };
            const end = (e) => {
                e.preventDefault();
                this.virtualInput[dir] = false;
                btn.classList.remove('pressed');
            };
            btn.addEventListener('touchstart', start, { passive: false });
            btn.addEventListener('touchend', end, { passive: false });
            btn.addEventListener('mousedown', start);
            btn.addEventListener('mouseup', end);
            btn.addEventListener('mouseleave', end);
            btn.addEventListener('contextmenu', (e) => e.preventDefault());
        };

        bindDpad('btnDpadUp', 'up');
        bindDpad('btnDpadDown', 'down');
        bindDpad('btnDpadLeft', 'left');
        bindDpad('btnDpadRight', 'right');

        // USE button
        const btnUse = document.getElementById('btnUseTask');
        if (btnUse) {
            btnUse.addEventListener('click', () => {
                if (this.activeConsole && !this.isModalOpen()) {
                    this.openTaskModal(this.activeConsole);
                }
            });
        }

        // Emergency button
        const btnEmergency = document.getElementById('btnEmergencyAction');
        if (btnEmergency) {
            btnEmergency.addEventListener('click', () => {
                this.triggerEmergencyMeeting();
            });
        }

        // Mini-Map Toggle
        const btnMap = document.getElementById('btnToggleMiniMap');
        if (btnMap) {
            btnMap.addEventListener('click', () => this.toggleMiniMap());
        }

        // Audio Toggle
        const btnAudio = document.getElementById('btnToggleAudio');
        const audioIconWrapper = document.getElementById('audioIconWrapper');
        if (btnAudio) {
            btnAudio.addEventListener('click', () => {
                window.auAudio.init();
                const isMuted = !window.auAudio.muted;
                window.auAudio.setMuted(isMuted);
                if (audioIconWrapper) {
                    audioIconWrapper.innerHTML = `<i data-lucide="${isMuted ? 'volume-x' : 'volume-2'}" id="iconAudio" class="w-4 h-4 ${isMuted ? 'text-slate-400' : 'text-emerald-400'}" aria-hidden="true"></i>`;
                    if (typeof lucide !== 'undefined') lucide.createIcons();
                }
            });
        }

        // Task List Collapse
        const btnCollapse = document.getElementById('btnCollapseTasks');
        const taskList = document.getElementById('hudTaskItemsList');
        const chevron = document.getElementById('taskChevronIcon');
        if (btnCollapse && taskList) {
            btnCollapse.addEventListener('click', () => {
                taskList.classList.toggle('hidden');
                if (chevron) {
                    chevron.classList.toggle('rotate-180');
                }
            });
        }

        // Modal Task Close
        const btnCloseTask = document.getElementById('btnCloseTaskModal');
        const btnNextTask = document.getElementById('btnNextOrCloseTask');
        const taskBackdrop = document.getElementById('taskBackdrop');
        if (btnCloseTask) btnCloseTask.addEventListener('click', () => this.closeTaskModal());
        if (taskBackdrop) taskBackdrop.addEventListener('click', () => this.closeTaskModal());
        if (btnNextTask) btnNextTask.addEventListener('click', () => this.closeTaskModal());

        // Emergency Meeting Modal Listeners
        const btnCloseMeeting = document.getElementById('btnCloseEmergencyMeeting');
        const meetingBackdrop = document.getElementById('emergencyMeetingBackdrop');
        if (btnCloseMeeting) btnCloseMeeting.addEventListener('click', () => this.closeEmergencyMeeting());
        if (meetingBackdrop) meetingBackdrop.addEventListener('click', () => this.closeEmergencyMeeting());

        // Host Classroom Projector Toolbar Listeners
        const btnHostSabotage = document.getElementById('btnHostTriggerSabotage');
        const btnHostMeeting = document.getElementById('btnHostEmergencyMeeting');
        const btnToggleProjector = document.getElementById('btnToggleProjectorView');
        if (btnHostSabotage) btnHostSabotage.addEventListener('click', () => this.triggerHostSabotage());
        if (btnHostMeeting) btnHostMeeting.addEventListener('click', () => this.triggerEmergencyMeeting());
        if (btnToggleProjector) btnToggleProjector.addEventListener('click', () => this.toggleProjectorView());

        // Color Customizer Modal
        const btnOpenColor = document.getElementById('btnOpenColorPicker');
        const btnCloseColor = document.getElementById('btnCloseColorPicker');
        const colorBackdrop = document.getElementById('colorPickerBackdrop');
        const btnConfirmColor = document.getElementById('btnConfirmColor');

        if (btnOpenColor) btnOpenColor.addEventListener('click', () => this.openColorModal());
        if (btnCloseColor) btnCloseColor.addEventListener('click', () => this.closeColorModal());
        if (colorBackdrop) colorBackdrop.addEventListener('click', () => this.closeColorModal());
        if (btnConfirmColor) btnConfirmColor.addEventListener('click', () => this.closeColorModal());

        // Sabotage Alert Button
        const btnSolveSabotage = document.getElementById('btnSolveSabotage');
        if (btnSolveSabotage) {
            btnSolveSabotage.addEventListener('click', () => this.openSabotageModal());
        }

        // Play Again on Victory
        const btnPlayAgain = document.getElementById('btnPlayAgain');
        if (btnPlayAgain) {
            btnPlayAgain.addEventListener('click', () => {
                location.reload();
            });
        }
    }

    isModalOpen() {
        const modals = ['modalTaskQuiz', 'modalColorPicker', 'modalEmergencyMeeting', 'modalSabotageQuiz', 'modalVictory'];
        return modals.some(id => {
            const el = document.getElementById(id);
            return el && !el.classList.contains('hidden');
        });
    }

    toggleMiniMap() {
        const mapWrapper = document.getElementById('miniMapWrapper');
        if (mapWrapper) {
            mapWrapper.classList.toggle('hidden');
        }
    }

    allTasksDone() {
        return this.tasks.every(t => t.completed);
    }

    // -------------------------------------------------------------------------
    // Main Loop
    // -------------------------------------------------------------------------
    loop(timestamp) {
        const dt = Math.min((timestamp - this.lastTime) / 1000, 0.1);
        this.lastTime = timestamp;

        if (!this.isModalOpen() && this.imagesLoaded) {
            this.update(dt);
        }

        this.render();
        this.renderMiniMap();

        requestAnimationFrame((t) => this.loop(t));
    }

    // -------------------------------------------------------------------------
    // Physics & Movement
    // -------------------------------------------------------------------------
    update(dt) {
        // Interpolasi pergerakan crewmate lain (Reverb WebSockets)
        this.otherCrewmates.forEach(oc => {
            if (oc.targetX !== undefined) {
                const odx = oc.targetX - oc.x;
                const ody = oc.targetY - oc.y;
                if (Math.hypot(odx, ody) > 1.5) {
                    oc.x += odx * Math.min(1, dt * 14);
                    oc.y += ody * Math.min(1, dt * 14);
                }
            }
        });

        let dx = 0;
        let dy = 0;

        if (this.keys['w'] || this.keys['arrowup']) dy -= 1;
        if (this.keys['s'] || this.keys['arrowdown']) dy += 1;
        if (this.keys['a'] || this.keys['arrowleft']) dx -= 1;
        if (this.keys['d'] || this.keys['arrowright']) dx += 1;

        if (dx !== 0 && dy !== 0) {
            dx *= 0.7071;
            dy *= 0.7071;
        }

        // Virtual analog priority & smooth 360-degree vector
        if (this.analogInput && (this.analogInput.x !== 0 || this.analogInput.y !== 0)) {
            dx = this.analogInput.x;
            dy = this.analogInput.y;
        } else if (this.virtualInput.up || this.virtualInput.down || this.virtualInput.left || this.virtualInput.right) {
            if (this.virtualInput.up) dy -= 1;
            if (this.virtualInput.down) dy += 1;
            if (this.virtualInput.left) dx -= 1;
            if (this.virtualInput.right) dx += 1;
            if (dx !== 0 && dy !== 0) {
                dx *= 0.7071;
                dy *= 0.7071;
            }
        }

        const moveMagnitude = Math.hypot(dx, dy);
        this.player.isMoving = moveMagnitude > 0.05;

        if (this.player.isMoving) {
            window.auAudio.init();
            if (dx > 0.05) this.player.facingRight = true;
            if (dx < -0.05) this.player.facingRight = false;

            this.player.walkCycle += dt * 14;
            this.broadcastMyPosition(false);

            this.stepAudioTimer += dt;
            if (this.stepAudioTimer > 0.28) {
                window.auAudio.playFootstep();
                this.stepAudioTimer = 0;
            }

            const moveStepX = dx * this.player.speed * dt;
            const moveStepY = dy * this.player.speed * dt;

            // Pisahkan pergerakan sumbu X dan Y (Wall Sliding Collision)
            // 1. Sumbu X
            if (moveStepX !== 0) {
                this.player.x += moveStepX;
                if (this.isColliding(this.player.x, this.player.y)) {
                    this.player.x -= moveStepX;
                }
            }

            // 2. Sumbu Y
            if (moveStepY !== 0) {
                this.player.y += moveStepY;
                if (this.isColliding(this.player.x, this.player.y)) {
                    this.player.y -= moveStepY;
                }
            }

            // Clamping batas map (MAP_WIDTH: 3200, MAP_HEIGHT: 1791)
            const pad = 24;
            this.player.x = Math.max(pad, Math.min(this.mapWidth - pad, this.player.x));
            this.player.y = Math.max(pad, Math.min(this.mapHeight - 40, this.player.y));
        }

        // Camera Smooth Follow
        this.camera.x += (this.player.x - this.camera.x) * 6 * dt;
        this.camera.y += (this.player.y - this.camera.y) * 6 * dt;

        // Proximity to Task Consoles
        this.checkTaskProximity();

        // Update Current Room Location in HUD
        const currentRoom = this.getCurrentRoom();
        const roomPill = document.getElementById('hudCurrentRoom');
        if (roomPill && currentRoom) {
            roomPill.textContent = currentRoom.name;
        }
    }

    /**
     * Hitbox khusus area kaki/sepatu (Foot Collider)
     * Lebar: 24px, Tinggi: 12px, Offset Y: +16px
     * Memberi efek natural: visor/badan bisa sedikit overlap di depan dinding atas.
     */
    getFootCollider(x = this.player.x, y = this.player.y) {
        const width = 24;
        const height = 12;
        const offsetY = 16;
        return {
            x: x - width / 2,
            y: y + offsetY,
            width: width,
            height: height
        };
    }

    /**
     * AABB (Axis-Aligned Bounding Box) Collision Test
     */
    checkAABB(a, b) {
        const bw = b.width !== undefined ? b.width : (b.w !== undefined ? b.w : 0);
        const bh = b.height !== undefined ? b.height : (b.h !== undefined ? b.h : 0);
        return (
            a.x < b.x + bw &&
            a.x + a.width > b.x &&
            a.y < b.y + bh &&
            a.y + a.height > b.y
        );
    }

    /**
     * Mengecek apakah posisi (x, y) mengalami tabrakan dengan dinding/obstacle
     */
    isColliding(x, y) {
        const foot = this.getFootCollider(x, y);

        // 1. Clamping batas luar peta (MAP_WIDTH: 3200, MAP_HEIGHT: 1791)
        if (foot.x < 50 || foot.x + foot.width > this.mapWidth - 50 ||
            foot.y < 50 || foot.y + foot.height > this.mapHeight - 50) {
            return true;
        }

        // 2. Alpha mask luar angkasa (jika tersedia)
        if (this.collisionMask) {
            const mx = Math.floor((foot.x + foot.width / 2) / 4);
            const my = Math.floor((foot.y + foot.height / 2) / 4);
            if (mx >= 0 && mx < 800 && my >= 0 && my < 448) {
                if (this.collisionMask[my * 800 + mx] === 0) {
                    return true;
                }
            }
        }

        // 3. Tabrakan dengan balok dinding solid (this.walls)
        for (let i = 0; i < this.walls.length; i++) {
            if (this.checkAABB(foot, this.walls[i])) {
                return true;
            }
        }

        // 4. Tabrakan dengan meja / rintangan mesin silinder (this.obstacles)
        const fcx = foot.x + foot.width / 2;
        const fcy = foot.y + foot.height / 2;
        for (let i = 0; i < this.obstacles.length; i++) {
            const obs = this.obstacles[i];
            if (Math.hypot(fcx - obs.x, fcy - obs.y) < obs.radius) {
                return true;
            }
        }

        return false;
    }

    isWalkable(x, y) {
        return !this.isColliding(x, y);
    }


    getCurrentRoom() {
        for (const r of this.rooms) {
            if (r.isWeapons) {
                if (this.player.x >= 2360 && this.player.x <= 2600 &&
                    this.player.y >= 220 && this.player.y <= 425) {
                    return r;
                }
            } else if (r.isNavigation) {
                if (this.player.x >= 2800 && this.player.x <= 3080 &&
                    this.player.y >= 610 && this.player.y <= 850) {
                    return r;
                }
            } else if (this.player.x >= r.x && this.player.x <= r.x + r.w &&
                this.player.y >= r.y && this.player.y <= r.y + r.h) {
                return r;
            }
        }
        for (const c of this.corridors) {
            if (this.player.x >= c.x && this.player.x <= c.x + c.w &&
                this.player.y >= c.y && this.player.y <= c.y + c.h) {
                return { name: c.name || 'Koridor Kapal (Hallway)' };
            }
        }
        return { name: 'Koridor Kapal (Hallway)' };
    }

    checkTaskProximity() {
        const PROXIMITY_DIST = 105;
        let nearestTask = null;
        let minDist = Infinity;

        for (const t of this.tasks) {
            const dist = Math.hypot(this.player.x - t.x, this.player.y - t.y);
            if (dist < PROXIMITY_DIST && dist < minDist) {
                minDist = dist;
                nearestTask = t;
            }
        }

        this.activeConsole = nearestTask;

        const btnUse = document.getElementById('btnUseTask');
        const btnUseLabel = document.getElementById('btnUseLabel');
        const prompt = document.getElementById('proximityPrompt');
        const promptText = document.getElementById('promptText');

        if (nearestTask) {
            if (btnUse) {
                btnUse.removeAttribute('disabled');
                btnUse.classList.add('available');
            }
            if (btnUseLabel) {
                btnUseLabel.textContent = nearestTask.completed ? 'SELESAI' : 'TASK';
            }
            if (prompt) {
                prompt.classList.remove('hidden');
                const screenPos = this.worldToScreen(nearestTask.x, nearestTask.y - 45);
                prompt.style.left = `${screenPos.x}px`;
                prompt.style.top = `${screenPos.y}px`;
                if (promptText) {
                    promptText.textContent = nearestTask.completed ? 'LIHAT TASK' : 'BUKA TASK';
                }
            }
        } else {
            if (btnUse) {
                btnUse.setAttribute('disabled', 'true');
                btnUse.classList.remove('available');
            }
            if (btnUseLabel) {
                btnUseLabel.textContent = 'USE';
            }
            if (prompt) {
                prompt.classList.add('hidden');
            }
        }
    }

    worldToScreen(wx, wy) {
        const ox = this.canvas.width / 2 - this.camera.x;
        const oy = this.canvas.height / 2 - this.camera.y;
        return { x: wx + ox, y: wy + oy };
    }

    // -------------------------------------------------------------------------
    // Canvas 2D Rendering with Authentic Textures
    // -------------------------------------------------------------------------
    render() {
        const ctx = this.ctx;
        const w = this.canvas.width;
        const h = this.canvas.height;

        ctx.clearRect(0, 0, w, h);

        const ox = w / 2 - this.camera.x;
        const oy = h / 2 - this.camera.y;

        ctx.save();
        ctx.translate(ox, oy);

        // 1. Draw Space Stars Background
        this.renderSpaceBackground(ctx);

        // 2. Draw Authentic The Skeld Full Map Texture
        this.renderFullMap(ctx);

        // 3. Draw Animated Engine Plasma Thrusters
        this.renderEngineThrusters(ctx);

        // 4. Draw Task Stations with Visual Props
        this.tasks.forEach(t => {
            this.renderTaskConsole(ctx, t);
        });

        // 4B. Draw Other Online Crewmates (Reverb WebSockets)
        this.otherCrewmates.forEach(oc => {
            this.renderCrewmate(ctx, oc.x, oc.y, oc.color || 'blue', oc.facingRight, oc.walkCycle || 0, oc.name);
        });

        // 5. Draw Player Crewmate
        this.renderCrewmate(ctx, this.player.x, this.player.y, this.selectedColorKey, this.player.facingRight, this.player.walkCycle, this.player.name);

        // 6. Subtle Ambient Vignette Lighting
        this.renderAtmosphericLighting(ctx);

        ctx.restore();
    }

    renderSpaceBackground(ctx) {
        // Deep infinite space
        ctx.fillStyle = '#050814';
        ctx.fillRect(-1200, -1000, this.mapWidth + 2400, this.mapHeight + 2000);

        // Stars texture
        if (this.images.stars) {
            const ptrn = ctx.createPattern(this.images.stars, 'repeat');
            if (ptrn) {
                ctx.fillStyle = ptrn;
                ctx.globalAlpha = 0.65;
                ctx.fillRect(-1200, -1000, this.mapWidth + 2400, this.mapHeight + 2000);
                ctx.globalAlpha = 1.0;
            }
        }
    }

    renderFullMap(ctx) {
        const mapImg = this.images.map || this.images.mapPng;
        if (mapImg && mapImg.complete && mapImg.naturalWidth > 0) {
            ctx.drawImage(mapImg, 0, 0, this.mapWidth, this.mapHeight);
        } else {
            // High-detail schematic fallback while image finishes loading
            ctx.fillStyle = '#1e293b';
            this.rooms.forEach(r => {
                ctx.fillRect(r.x, r.y, r.w, r.h);
            });
            this.corridors.forEach(c => {
                ctx.fillRect(c.x, c.y, c.w, c.h);
            });
        }
    }

    renderEngineThrusters(ctx) {
        // Rear Thruster exhaust animation (Left side of Skeld ship)
        const t = performance.now() / 150;
        const flamePulse = Math.sin(t) * 12;

        const thrusters = [
            { x: 30, y: 720, w: 90 + flamePulse, h: 48 },
            { x: 30, y: 920, w: 95 - flamePulse, h: 52 },
            { x: 30, y: 1110, w: 85 + flamePulse, h: 46 }
        ];

        thrusters.forEach(th => {
            const grad = ctx.createRadialGradient(th.x, th.y, 5, th.x, th.y, th.w);
            grad.addColorStop(0, 'rgba(56, 189, 248, 0.9)');
            grad.addColorStop(0.4, 'rgba(14, 165, 233, 0.55)');
            grad.addColorStop(1, 'rgba(2, 132, 199, 0)');

            ctx.save();
            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.ellipse(th.x - th.w * 0.4, th.y, th.w, th.h * 0.5, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        });
    }

    renderAtmosphericLighting(ctx) {
        // Gentle ship light around the crewmate
        const px = this.player.x;
        const py = this.player.y;
        const rad = ctx.createRadialGradient(px, py, 60, px, py, 380);
        rad.addColorStop(0, 'rgba(255, 255, 255, 0.05)');
        rad.addColorStop(0.7, 'rgba(15, 23, 42, 0.12)');
        rad.addColorStop(1, 'rgba(5, 8, 20, 0.45)');

        ctx.save();
        ctx.fillStyle = rad;
        ctx.fillRect(px - 450, py - 450, 900, 900);
        ctx.restore();
    }

    renderTaskConsole(ctx, t) {
        const isNear = this.activeConsole === t;
        const pulse = Math.sin(performance.now() / 200) * 4;

        // Authentic Among Us Ground Interaction Aura
        ctx.save();
        ctx.beginPath();
        ctx.arc(t.x, t.y, 28 + (isNear ? pulse : 0), 0, Math.PI * 2);
        if (t.completed) {
            ctx.fillStyle = 'rgba(16, 185, 129, 0.15)';
            ctx.strokeStyle = 'rgba(16, 185, 129, 0.8)';
            ctx.lineWidth = 2;
        } else if (isNear) {
            ctx.fillStyle = 'rgba(250, 204, 21, 0.25)';
            ctx.strokeStyle = '#facc15';
            ctx.lineWidth = 3;
            ctx.shadowColor = '#facc15';
            ctx.shadowBlur = 12;
        } else {
            ctx.fillStyle = 'rgba(245, 158, 11, 0.12)';
            ctx.strokeStyle = 'rgba(245, 158, 11, 0.5)';
            ctx.lineWidth = 1.5;
        }
        ctx.fill();
        ctx.stroke();

        // Pulsing core beacon
        ctx.beginPath();
        ctx.arc(t.x, t.y, isNear ? 6 : 4, 0, Math.PI * 2);
        ctx.fillStyle = t.completed ? '#10b981' : (isNear ? '#fde047' : '#f59e0b');
        ctx.fill();
        ctx.restore();
    }

    /**
     * Authentic Vector Rendering of Among Us Crewmate
     */
    renderCrewmate(ctx, x, y, colorKey, facingRight, walkCycle, name) {
        const c = this.colors[colorKey] || this.colors.red;
        const isWalking = walkCycle && walkCycle > 0.05;
        const legOffset = isWalking ? Math.sin(walkCycle) * 8 : 0;
        const bob = isWalking ? Math.abs(Math.cos(walkCycle)) * 3.5 : 0;

        ctx.save();
        ctx.translate(x, y - bob);

        if (!facingRight) {
            ctx.scale(-1, 1);
        }

        // Shadow under player
        ctx.beginPath();
        ctx.ellipse(0, 27 + bob, 23, 10, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(0, 0, 0, 0.48)';
        ctx.fill();

        // 1. Oxygen Backpack
        ctx.fillStyle = c.shadow;
        ctx.fillRect(-29, -12, 13, 29);
        ctx.fillStyle = c.main;
        ctx.fillRect(-29, -10, 11, 25);
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 3.8;
        ctx.strokeRect(-29, -12, 13, 29);

        // 2. Left & Right Legs
        ctx.fillStyle = c.main;
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 3.8;

        // Left Leg
        ctx.beginPath();
        ctx.roundRect(-16, 12 + legOffset, 12, 19, 6);
        ctx.fill();
        ctx.stroke();

        // Right Leg
        ctx.beginPath();
        ctx.roundRect(4, 12 - legOffset, 12, 19, 6);
        ctx.fill();
        ctx.stroke();

        // 3. Crewmate Body Capsule
        ctx.beginPath();
        ctx.roundRect(-18, -26, 36, 44, [18, 18, 8, 8]);
        ctx.fillStyle = c.main;
        ctx.fill();

        // Body Bottom Shadow
        ctx.beginPath();
        ctx.roundRect(-16, 2, 32, 14, [0, 0, 8, 8]);
        ctx.fillStyle = c.shadow;
        ctx.fill();

        ctx.beginPath();
        ctx.roundRect(-18, -26, 36, 44, [18, 18, 8, 8]);
        ctx.stroke();

        // 4. Cyan Visor (The Goggles)
        ctx.beginPath();
        ctx.roundRect(0, -18, 27, 18, 9);
        ctx.fillStyle = '#22d3ee';
        ctx.fill();
        ctx.strokeStyle = '#000000';
        ctx.lineWidth = 3.8;
        ctx.stroke();

        // Visor Reflection
        ctx.beginPath();
        ctx.roundRect(4, -16, 16, 6, 3);
        ctx.fillStyle = '#cffafe';
        ctx.fill();

        ctx.restore();

        // 5. Name Label Above Head
        if (name) {
            ctx.save();
            ctx.font = '800 12px "Plus Jakarta Sans", sans-serif';
            ctx.textAlign = 'center';
            const textWidth = ctx.measureText(name).width;

            // Name pill background
            ctx.fillStyle = 'rgba(15, 23, 42, 0.88)';
            ctx.roundRect(x - textWidth / 2 - 8, y - 50 - bob, textWidth + 16, 20, 8);
            ctx.fill();

            // Name text
            ctx.fillStyle = '#ffffff';
            ctx.fillText(name, x, y - 36 - bob);
            ctx.restore();
        }
    }

    // -------------------------------------------------------------------------
    // Mini-Map Radar Rendering
    // -------------------------------------------------------------------------
    renderMiniMap() {
        const mctx = this.miniCtx;
        const mw = this.miniCanvas.width;
        const mh = this.miniCanvas.height;

        mctx.clearRect(0, 0, mw, mh);

        const sx = mw / this.mapWidth;
        const sy = mh / this.mapHeight;

        // Draw Holographic Radar Map Background
        if (this.images.miniMap && this.images.miniMap.complete && this.images.miniMap.naturalWidth > 0) {
            mctx.save();
            mctx.globalAlpha = 0.88;
            mctx.drawImage(this.images.miniMap, 0, 0, mw, mh);
            mctx.restore();
        } else {
            mctx.fillStyle = '#1e293b';
            this.rooms.forEach(r => {
                mctx.fillRect(r.x * sx, r.y * sy, r.w * sx, r.h * sy);
            });
            this.corridors.forEach(c => {
                mctx.fillRect(c.x * sx, c.y * sy, c.w * sx, c.h * sy);
            });
        }

        // Draw Tasks on Radar
        this.tasks.forEach(t => {
            mctx.beginPath();
            mctx.arc(t.x * sx, t.y * sy, 4.2, 0, Math.PI * 2);
            mctx.fillStyle = t.completed ? '#10b981' : '#f59e0b';
            mctx.fill();
            mctx.strokeStyle = '#000000';
            mctx.lineWidth = 1.2;
            mctx.stroke();
        });

        // Draw Player on Radar (Pulsating Ping)
        const pulse = (Math.sin(performance.now() / 200) + 1) * 2;
        mctx.beginPath();
        mctx.arc(this.player.x * sx, this.player.y * sy, 4 + pulse, 0, Math.PI * 2);
        mctx.fillStyle = 'rgba(56, 189, 248, 0.35)';
        mctx.fill();

        mctx.beginPath();
        mctx.arc(this.player.x * sx, this.player.y * sy, 4.5, 0, Math.PI * 2);
        mctx.fillStyle = '#38bdf8';
        mctx.fill();
        mctx.strokeStyle = '#ffffff';
        mctx.lineWidth = 1.5;
        mctx.stroke();
    }

    // -------------------------------------------------------------------------
    // Modals & Gameplay Interactions
    // -------------------------------------------------------------------------
    openTaskModal(task) {
        if (this.taskAutoCloseTimer) {
            clearTimeout(this.taskAutoCloseTimer);
            this.taskAutoCloseTimer = null;
        }

        window.auAudio.playTaskOpen();
        const modal = document.getElementById('modalTaskQuiz');
        const card = document.getElementById('taskTerminalCard');
        if (!modal) return;

        this.currentQuestionIdx = task.idx;
        const q = task.question;

        const roomSubtitle = document.getElementById('modalTaskRoomSubtitle');
        const title = document.getElementById('modalTaskTitle');
        const qNum = document.getElementById('modalQuestionNumber');
        const qText = document.getElementById('modalQuestionText');
        const optsContainer = document.getElementById('modalOptionsContainer');
        const expBox = document.getElementById('modalExplanationBox');
        const statusText = document.getElementById('modalTerminalStatus');
        const btnNext = document.getElementById('btnNextOrCloseTask');

        if (roomSubtitle) roomSubtitle.textContent = this.isHost ? `👑 TINJAU GURU: TASK ${task.roomName.toUpperCase()}` : `TASK: ${task.roomName.toUpperCase()}`;
        if (title) title.textContent = `${task.title} - Modul Kuis SMP`;
        if (qNum) qNum.textContent = `SOAL #${q.nomor || (task.idx + 1)}`;
        if (qText) qText.textContent = q.pertanyaan || q.question || q.soal || 'Pertanyaan Kuis';
        if (expBox) expBox.classList.add('hidden');
        if (statusText) statusText.textContent = this.isHost ? 'Mode Tinjauan Guru 👑' : (task.completed ? 'Sudah Selesai ✅' : 'Menunggu Input');

        if (btnNext) {
            btnNext.innerHTML = '<span>Lanjutkan</span> <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>';
            btnNext.classList.remove('ring-2', 'ring-emerald-400', 'animate-pulse');
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        // Render Answer Options
        if (optsContainer) {
            const rawOpts = q.pilihan || q.options || [];
            const normalizedOpts = rawOpts.map((opt, optIdx) => {
                if (typeof opt === 'object' && opt !== null) {
                    return {
                        kode: opt.kode || String.fromCharCode(65 + optIdx),
                        teks: opt.teks || opt.text || '',
                        benar: !!(opt.benar || opt.is_correct || q.jawaban === optIdx || q.answer === optIdx)
                    };
                }
                const isCorrect = (q.jawaban === optIdx || q.answer === optIdx || q.correct_answer === optIdx);
                return {
                    kode: String.fromCharCode(65 + optIdx),
                    teks: String(opt),
                    benar: isCorrect
                };
            });

            optsContainer.innerHTML = normalizedOpts.map((opt, optIdx) => `
                <button type="button" class="au-option-btn w-full p-3.5 sm:p-4 rounded-2xl flex items-center justify-between text-left font-bold text-xs sm:text-sm text-slate-100 transition-all ${(task.completed || this.isHost) && opt.benar ? 'correct ring-2 ring-emerald-500' : ''}" data-idx="${optIdx}" data-correct="${opt.benar ? 'true' : 'false'}">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-xl bg-slate-800 border border-slate-700 font-mono font-black flex items-center justify-center text-sm shrink-0">
                            ${opt.kode}
                        </span>
                        <span class="leading-snug">${this.escapeHtml(opt.teks)} ${this.isHost && opt.benar ? '✅ (Kunci)' : ''}</span>
                    </div>
                    <span class="opt-check font-black text-sm ${this.isHost && opt.benar ? '' : 'hidden'}">✓</span>
                </button>
            `).join('');

            optsContainer.querySelectorAll('.au-option-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (this.isHost) {
                        const why = q.pembahasan || q.explanation || 'Kunci jawaban telah diverifikasi oleh Guru.';
                        if (expBox) {
                            expBox.classList.remove('hidden');
                            const expContent = document.getElementById('modalExplanationContent');
                            if (expContent) expContent.innerHTML = `<strong>Tinjauan Guru:</strong> ${this.escapeHtml(why)}`;
                        }
                        return;
                    }
                    this.handleOptionClick(btn, task, q);
                });
            });
        }

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
            if (card) {
                card.classList.remove('scale-95');
                card.classList.add('scale-100');
            }
        });
    }

    handleOptionClick(btn, task, q) {
        if (task.completed) return;

        const isCorrect = btn.getAttribute('data-correct') === 'true';
        const optIdx = parseInt(btn.getAttribute('data-idx'), 10);
        const optData = (q.pilihan || [])[optIdx] || {};

        const allButtons = document.querySelectorAll('.au-option-btn');
        allButtons.forEach(b => b.setAttribute('disabled', 'true'));

        const expBox = document.getElementById('modalExplanationBox');
        const expHeader = document.getElementById('modalExplanationHeader');
        const expText = document.getElementById('modalExplanationText');
        const statusText = document.getElementById('modalTerminalStatus');
        const btnNext = document.getElementById('btnNextOrCloseTask');

        if (isCorrect) {
            btn.classList.add('correct');
            window.auAudio.playTaskComplete();

            task.completed = true;
            this.totalScore += 100;
            if (statusText) statusText.textContent = 'TASK SELESAI! (+100 Poin)';

            // Sinkronisasi submit task ke backend Laravel 13
            this.submitTaskToServer(task.idx, true);

            if (expBox && expHeader && expText) {
                expBox.classList.remove('hidden', 'border-red-500');
                expBox.classList.add('border-emerald-500');
                expHeader.className = 'text-[11px] uppercase tracking-wider font-black flex items-center gap-1.5 text-emerald-400';
                expHeader.innerHTML = '<i data-lucide="circle-check" class="w-3.5 h-3.5"></i> Jawaban Benar! Bimbingan AI:';
                expText.textContent = optData.penjelasan || 'Luar biasa! Pemahaman konsep materi Anda sangat tepat.';
            }

            this.updateHUD();

            if (btnNext) {
                btnNext.innerHTML = '<span>Lanjutkan Eksplorasi</span> <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>';
                btnNext.classList.add('ring-2', 'ring-emerald-400', 'animate-pulse');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }

            if (this.allTasksDone()) {
                setTimeout(() => {
                    this.closeTaskModal();
                    this.triggerVictory();
                }, 1400);
            } else {
                // Countdown otomatis 2.5 detik agar murid langsung lanjut eksplorasi
                let remaining = 2;
                if (statusText) statusText.textContent = `TASK SELESAI! Lanjut jelajah dalam ${remaining}s...`;
                const timerInterval = setInterval(() => {
                    remaining -= 1;
                    if (remaining > 0 && statusText) {
                        statusText.textContent = `TASK SELESAI! Lanjut jelajah dalam ${remaining}s...`;
                    } else {
                        clearInterval(timerInterval);
                    }
                }, 1000);

                this.taskAutoCloseTimer = setTimeout(() => {
                    clearInterval(timerInterval);
                    this.closeTaskModal();
                }, 2500);
            }
        } else {
            btn.classList.add('wrong');
            window.auAudio.playWrongBuzz();

            if (statusText) statusText.textContent = 'Jawaban Salah - Coba Lagi';

            if (expBox && expHeader && expText) {
                expBox.classList.remove('hidden', 'border-emerald-500');
                expBox.classList.add('border-red-500');
                expHeader.className = 'text-[11px] uppercase tracking-wider font-black flex items-center gap-1.5 text-red-400';
                expHeader.innerHTML = '<i data-lucide="circle-alert" class="w-3.5 h-3.5"></i> Kurang Tepat! Bimbingan AI:';
                expText.textContent = optData.penjelasan || 'Perhatikan kembali petunjuk dan konsep materi soal ini.';
            }

            setTimeout(() => {
                allButtons.forEach(b => {
                    b.removeAttribute('disabled');
                    b.classList.remove('wrong');
                });
            }, 1200);
        }

        if (typeof lucide !== 'undefined') lucide.createIcons();
    }

    closeTaskModal() {
        if (this.taskAutoCloseTimer) {
            clearTimeout(this.taskAutoCloseTimer);
            this.taskAutoCloseTimer = null;
        }

        const modal = document.getElementById('modalTaskQuiz');
        const card = document.getElementById('taskTerminalCard');
        if (!modal) return;

        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        if (card) {
            card.classList.remove('scale-100');
            card.classList.add('scale-95');
        }
        modal.classList.add('hidden');
        this.activeConsole = null;
    }


    // -------------------------------------------------------------------------
    // HUD Update
    // -------------------------------------------------------------------------
    updateHUD() {
        const completedCount = this.tasks.filter(t => t.completed).length;
        const totalCount = this.tasks.length;
        const pct = Math.round((completedCount / totalCount) * 100);

        const bar = document.getElementById('taskProgressBar');
        const pctText = document.getElementById('taskPercentageText');
        if (bar) bar.style.width = `${pct}%`;
        if (pctText) pctText.textContent = `${pct}%`;

        const doneCountEl = document.getElementById('taskDoneCount');
        const totalCountEl = document.getElementById('taskTotalCount');
        if (doneCountEl) doneCountEl.textContent = completedCount;
        if (totalCountEl) totalCountEl.textContent = totalCount;

        const list = document.getElementById('hudTaskItemsList');
        if (list) {
            list.innerHTML = this.tasks.map(t => `
                <li class="flex items-center gap-2 ${t.completed ? 'text-emerald-400 line-through' : 'text-slate-300'}">
                    <span class="w-2 h-2 rounded-full ${t.completed ? 'bg-emerald-400' : 'bg-yellow-400 animate-pulse'}"></span>
                    <span class="truncate">${t.roomName.split(' (')[0]}: ${t.title}</span>
                </li>
            `).join('');
        }
    }

    // -------------------------------------------------------------------------
    // Color Customizer Modal
    // -------------------------------------------------------------------------
    openColorModal() {
        const modal = document.getElementById('modalColorPicker');
        if (!modal) return;
        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
        });
        this.renderColorPreview();
    }

    closeColorModal() {
        const modal = document.getElementById('modalColorPicker');
        if (!modal) return;
        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        setTimeout(() => modal.classList.add('hidden'), 200);

        const badge = document.getElementById('hudPlayerColorBadge');
        if (badge) {
            badge.style.backgroundColor = this.colors[this.selectedColorKey].main;
        }
    }

    renderColorPalette() {
        const grid = document.getElementById('colorPaletteGrid');
        if (!grid) return;

        grid.innerHTML = Object.entries(this.colors).map(([key, c]) => `
            <button type="button" class="w-12 h-12 rounded-2xl border-2 transition-transform active:scale-90 flex items-center justify-center shadow-md ${key === this.selectedColorKey ? 'border-white ring-2 ring-emerald-400 scale-105' : 'border-black/40'}" style="background-color: ${c.main};" data-color="${key}">
                <span class="w-4 h-2 bg-cyan-200 rounded-full border border-black/30"></span>
            </button>
        `).join('');

        grid.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', () => {
                this.selectedColorKey = btn.getAttribute('data-color');
                this.renderColorPalette();
                this.renderColorPreview();
            });
        });
    }

    renderColorPreview() {
        const pCanvas = document.getElementById('colorPreviewCanvas');
        const pName = document.getElementById('previewColorName');
        if (!pCanvas) return;
        const pctx = pCanvas.getContext('2d');
        pctx.clearRect(0, 0, pCanvas.width, pCanvas.height);

        const col = this.colors[this.selectedColorKey];
        if (pName) pName.textContent = `${col.name} (${this.selectedColorKey.toUpperCase()})`;

        this.renderCrewmate(pctx, 48, 64, this.selectedColorKey, true, 0, '');
    }

    // -------------------------------------------------------------------------
    // Emergency Meeting / Sabotage (gamerulesspesifik.md)
    // -------------------------------------------------------------------------
    async triggerEmergencyMeeting() {
        if (this.emergencyMeetingActive) return;
        this.emergencyMeetingActive = true;
        this.emergencyTimeLeft = 25;

        window.auAudio.startSabotageAlarm();
        setTimeout(() => window.auAudio.stopSabotageAlarm(), 3500);

        // Open Emergency Meeting Modal
        const modal = document.getElementById('modalEmergencyMeeting');
        const callerText = document.getElementById('meetingCallerText');
        const timerText = document.getElementById('meetingTimerText');
        if (callerText) callerText.textContent = `Dipanggil oleh: ${this.player.name}`;
        if (timerText) timerText.textContent = `${this.emergencyTimeLeft}s`;

        this.renderMeetingCrewmates(this.participants);

        if (modal) {
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                modal.classList.add('opacity-100');
            });
        }

        if (this.gameChannel) {
            this.gameChannel.whisper('meeting-called', { called_by: this.player.name, time_left: 25 });
        }

        // Broadcast to server if room exists
        if (ROOM_DATA.code && ROOM_DATA.code !== 'SKELD99' && ROOM_DATA.code !== 'DEMO99') {
            try {
                await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/emergency-meeting`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({ caller: this.player.name })
                });
            } catch (e) {
                console.warn('Emergency meeting broadcast error:', e);
            }
        }

        // Countdown timer 25 seconds
        if (this.emergencyTimerId) clearInterval(this.emergencyTimerId);
        this.emergencyTimerId = setInterval(() => {
            this.emergencyTimeLeft -= 1;
            const tText = document.getElementById('meetingTimerText');
            if (tText) tText.textContent = `${this.emergencyTimeLeft}s`;

            if (this.emergencyTimeLeft <= 0) {
                this.closeEmergencyMeeting();
            }
        }, 1000);
    }

    closeEmergencyMeeting() {
        this.emergencyMeetingActive = false;
        if (this.emergencyTimerId) {
            clearInterval(this.emergencyTimerId);
            this.emergencyTimerId = null;
        }

        const modal = document.getElementById('modalEmergencyMeeting');
        if (!modal) return;
        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        modal.classList.add('hidden');
    }

    async triggerHostSabotage() {
        if (ROOM_DATA.code && ROOM_DATA.code !== 'SKELD99' && ROOM_DATA.code !== 'DEMO99') {
            try {
                await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/trigger-sabotage`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify({ type: 'O2_DEPLETION', duration: 45 })
                });
            } catch (e) {
                console.warn('Host sabotage trigger error:', e);
            }
        }
        if (this.gameChannel) {
            this.gameChannel.whisper('sabotage-triggered', { time_left: 45 });
        }
        this.triggerSabotage();
    }

    triggerSabotage() {
        if (this.sabotageActive || this.allTasksDone()) return;
        this.sabotageActive = true;
        this.sabotageTimeLeft = 45;

        window.auAudio.startSabotageAlarm();

        const banner = document.getElementById('sabotageAlertBanner');
        if (banner) banner.classList.remove('hidden');

        const overlay = document.querySelector('.sabotage-overlay');
        if (overlay) overlay.classList.add('active');

        if (this.sabotageTimerId) clearInterval(this.sabotageTimerId);
        this.sabotageTimerId = setInterval(() => {
            this.sabotageTimeLeft -= 1;
            const cd = document.getElementById('sabotageCountdown');
            const mcd = document.getElementById('sabotageModalTimer');
            if (cd) cd.textContent = `${this.sabotageTimeLeft}s`;
            if (mcd) mcd.textContent = `${this.sabotageTimeLeft} detik`;

            if (this.sabotageTimeLeft <= 0) {
                this.stopSabotage();
                alert('⚠️ Waktu Sabotase Berakhir! Sistem kapal distabilkan secara darurat.');
            }
        }, 1000);
    }

    stopSabotage() {
        this.sabotageActive = false;
        if (this.sabotageTimerId) {
            clearInterval(this.sabotageTimerId);
            this.sabotageTimerId = null;
        }
        window.auAudio.stopSabotageAlarm();

        const banner = document.getElementById('sabotageAlertBanner');
        if (banner) banner.classList.add('hidden');

        const overlay = document.querySelector('.sabotage-overlay');
        if (overlay) overlay.classList.remove('active');

        const modal = document.getElementById('modalSabotageQuiz');
        if (modal) modal.classList.add('hidden');
    }

    openSabotageModal() {
        const modal = document.getElementById('modalSabotageQuiz');
        if (!modal) return;
        modal.classList.remove('hidden');
        requestAnimationFrame(() => modal.classList.remove('opacity-0'));

        const container = document.getElementById('sabotageOptionsContainer');
        if (container) {
            container.innerHTML = `
                <button type="button" class="p-3.5 rounded-xl bg-slate-800 hover:bg-emerald-600 text-white font-bold text-xs transition-colors" id="btnSabotageA">A. 17 (Jawaban Benar)</button>
                <button type="button" class="p-3.5 rounded-xl bg-slate-800 hover:bg-red-600 text-white font-bold text-xs transition-colors" id="btnSabotageB">B. -17</button>
                <button type="button" class="p-3.5 rounded-xl bg-slate-800 hover:bg-red-600 text-white font-bold text-xs transition-colors" id="btnSabotageC">C. 47</button>
                <button type="button" class="p-3.5 rounded-xl bg-slate-800 hover:bg-red-600 text-white font-bold text-xs transition-colors" id="btnSabotageD">D. -47</button>
            `;
            document.getElementById('btnSabotageA')?.addEventListener('click', () => {
                this.resolveSabotageOnServer();
            });
            ['btnSabotageB', 'btnSabotageC', 'btnSabotageD'].forEach(id => {
                document.getElementById(id)?.addEventListener('click', () => {
                    window.auAudio.playWrongBuzz();
                    alert('❌ Kurang tepat! Hitung: 8 × 4 = 32, lalu (-15) + 32.');
                });
            });
        }
    }

    async resolveSabotageOnServer() {
        this.stopSabotage();
        window.auAudio.playTaskComplete();

        if (ROOM_DATA.code && ROOM_DATA.code !== 'SKELD99' && ROOM_DATA.code !== 'DEMO99') {
            try {
                await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/resolve-sabotage`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    }
                });
            } catch (e) {
                console.warn('Resolve sabotage error:', e);
            }
        }

        if (this.gameChannel) {
            this.gameChannel.whisper('sabotage-resolved', {});
        }

        alert('✅ Sabotase berhasil digagalkan! Sistem reaktor & oksigen The Skeld kembali stabil.');
    }

    // -------------------------------------------------------------------------
    // Realtime Multiplayer Synchronization (Laravel 13 & Projector Raid Battle)
    // -------------------------------------------------------------------------
    startRealtimeSync() {
        if (!ROOM_DATA.code || ROOM_DATA.code === 'SKELD99' || ROOM_DATA.code === 'DEMO99') {
            this.initDemoSimulation();
            return;
        }

        this.initRealtimeWebSocket();

        // Fallback polling periodik (setiap 6 detik)
        this.syncIntervalId = setInterval(() => {
            this.pollServerProgress();
        }, 6000);

        this.pollServerProgress();
    }

    initRealtimeWebSocket() {
        const connectChannel = () => {
            if (!window.Echo) {
                setTimeout(connectChannel, 150);
                return;
            }

            try {
                this.gameChannel = window.Echo.join('game.' + ROOM_DATA.code);

                this.gameChannel.here((members) => {
                    this.participants = members;
                    this.renderProjectorCrewmates(members);
                    if (this.emergencyMeetingActive) this.renderMeetingCrewmates(members);

                    members.forEach(m => {
                        if (String(m.id) !== String(MY_PLAYER_ID)) {
                            this.otherCrewmates.set(String(m.id), {
                                id: m.id,
                                name: m.name || 'Crewmate',
                                color: m.avatar || 'blue',
                                x: 1000 + (Math.random() - 0.5) * 80,
                                y: 550 + (Math.random() - 0.5) * 80,
                                targetX: 1000,
                                targetY: 550,
                                facingRight: true,
                                walkCycle: 0,
                                isMoving: false
                            });
                        }
                    });
                });

                this.gameChannel.joining((m) => {
                    if (String(m.id) !== String(MY_PLAYER_ID)) {
                        this.otherCrewmates.set(String(m.id), {
                            id: m.id,
                            name: m.name || 'Crewmate',
                            color: m.avatar || 'blue',
                            x: 1000,
                            y: 550,
                            targetX: 1000,
                            targetY: 550,
                            facingRight: true,
                            walkCycle: 0,
                            isMoving: false
                        });
                        this.participants.push(m);
                        this.renderProjectorCrewmates(this.participants);
                        if (this.emergencyMeetingActive) this.renderMeetingCrewmates(this.participants);
                    }
                });

                this.gameChannel.leaving((m) => {
                    this.otherCrewmates.delete(String(m.id));
                    this.participants = this.participants.filter(p => String(p.id) !== String(m.id));
                    this.renderProjectorCrewmates(this.participants);
                    if (this.emergencyMeetingActive) this.renderMeetingCrewmates(this.participants);
                });

                this.gameChannel.listenForWhisper('player-move', (data) => {
                    if (!data || !data.id || String(data.id) === String(MY_PLAYER_ID)) return;
                    const key = String(data.id);
                    let oc = this.otherCrewmates.get(key);
                    if (!oc) {
                        oc = {
                            id: data.id,
                            name: data.name || 'Crewmate',
                            color: data.color || 'blue',
                            x: data.x,
                            y: data.y,
                            targetX: data.x,
                            targetY: data.y,
                            facingRight: !!data.facingRight,
                            walkCycle: data.walkCycle || 0,
                            isMoving: !!data.isMoving
                        };
                        this.otherCrewmates.set(key, oc);
                    } else {
                        oc.targetX = data.x;
                        oc.targetY = data.y;
                        oc.facingRight = data.facingRight !== undefined ? data.facingRight : oc.facingRight;
                        oc.walkCycle = data.walkCycle || 0;
                        oc.isMoving = !!data.isMoving;
                        if (data.color) oc.color = data.color;
                    }
                });

                this.gameChannel.listenForWhisper('amongus-sync', (data) => {
                    if (data) this.handleServerSyncUpdate(data);
                });

                this.gameChannel.listenForWhisper('sabotage-triggered', (data) => {
                    if (!this.sabotageActive) {
                        this.triggerSabotage();
                        if (data && data.time_left) this.sabotageTimeLeft = data.time_left;
                    }
                });

                this.gameChannel.listenForWhisper('sabotage-resolved', () => {
                    if (this.sabotageActive) this.stopSabotage();
                });

                this.gameChannel.listenForWhisper('meeting-called', (data) => {
                    this.emergencyMeetingActive = true;
                    this.emergencyTimeLeft = (data && data.time_left) || 25;
                    window.auAudio.startSabotageAlarm();
                    setTimeout(() => window.auAudio.stopSabotageAlarm(), 3000);

                    const modal = document.getElementById('modalEmergencyMeeting');
                    const callerText = document.getElementById('meetingCallerText');
                    if (callerText) callerText.textContent = `Dipanggil oleh: ${(data && data.called_by) || 'Kru Kapal'}`;
                    this.renderMeetingCrewmates(this.participants);

                    if (modal) {
                        modal.classList.remove('hidden');
                        requestAnimationFrame(() => modal.classList.remove('opacity-0'));
                    }
                });

                this.gameChannel.listen('.GameSessionFinished', () => {
                    this.triggerVictory();
                });
            } catch (e) {
                console.warn('AmongUs realtime websocket error:', e);
            }
        };

        connectChannel();
    }

    broadcastMyPosition(force = false) {
        if (!this.gameChannel || !this.player) return;
        const now = performance.now();
        if (!force && now - this.lastMoveBroadcast < 80) return;
        this.lastMoveBroadcast = now;

        this.gameChannel.whisper('player-move', {
            id: MY_PLAYER_ID,
            name: this.player.name,
            color: this.selectedColorKey,
            x: Math.round(this.player.x),
            y: Math.round(this.player.y),
            facingRight: this.player.facingRight,
            walkCycle: Math.round(this.player.walkCycle * 10) / 10,
            isMoving: this.player.isMoving
        });
    }

    async pollServerProgress() {
        try {
            const resp = await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/sync-progress`, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            });

            if (resp.ok) {
                const data = await resp.json();
                this.handleServerSyncUpdate(data);
            }
        } catch (e) {
            console.warn('Sync poll error:', e);
        }
    }

    handleServerSyncUpdate(data) {
        if (!data || !data.success) return;

        // 1. Update Total Tasks Progress Bar & Boss HP
        this.syncHUDWithServerData(data);

        // 2. Sync Sabotage State from Server
        if (data.sabotage && data.sabotage.active && !this.sabotageActive) {
            this.triggerSabotage();
            if (data.sabotage.time_left) {
                this.sabotageTimeLeft = data.sabotage.time_left;
            }
        } else if (data.sabotage && !data.sabotage.active && this.sabotageActive) {
            this.stopSabotage();
        }

        // 3. Sync Emergency Meeting State from Server
        if (data.emergency_meeting && data.emergency_meeting.active && !this.emergencyMeetingActive) {
            this.emergencyMeetingActive = true;
            this.emergencyTimeLeft = data.emergency_meeting.time_left || 25;
            window.auAudio.startSabotageAlarm();
            setTimeout(() => window.auAudio.stopSabotageAlarm(), 3000);

            const modal = document.getElementById('modalEmergencyMeeting');
            const callerText = document.getElementById('meetingCallerText');
            if (callerText) callerText.textContent = `Dipanggil oleh: ${data.emergency_meeting.called_by || 'Guru Pengampu'}`;
            this.renderMeetingCrewmates(data.participants || []);

            if (modal) {
                modal.classList.remove('hidden');
                requestAnimationFrame(() => modal.classList.remove('opacity-0'));
            }
        } else if (data.emergency_meeting && !data.emergency_meeting.active && this.emergencyMeetingActive) {
            this.closeEmergencyMeeting();
        }

        // 4. Update Participants Grid for Host Projector Arena
        if (data.participants) {
            this.participants = data.participants;
            this.renderProjectorCrewmates(data.participants);
            if (this.emergencyMeetingActive) {
                this.renderMeetingCrewmates(data.participants);
            }
        }

        // 5. Host Animation: Trigger Attack lunges and Boss shake on recent attacks
        if (this.isHost && data.recent_attacks && data.recent_attacks.length > 0) {
            const latest = data.recent_attacks[data.recent_attacks.length - 1];
            if (!this.lastHandledAttackId || this.lastHandledAttackId !== latest.id) {
                this.lastHandledAttackId = latest.id;
                this.triggerBossAttackAnimation(latest);
            }
        }

        // 6. Check Victory
        if (data.is_victory && !this.victoryTriggered) {
            this.victoryTriggered = true;
            this.triggerVictory();
        }
    }

    syncHUDWithServerData(data) {
        if (!data) return;

        const pct = typeof data.progress_pct !== 'undefined' ? data.progress_pct : 0;
        const bar = document.getElementById('taskProgressBar');
        const pctText = document.getElementById('taskPercentageText');
        if (bar) bar.style.width = `${pct}%`;
        if (pctText) pctText.textContent = `${pct}%`;

        // Boss HP
        if (typeof data.boss_hp !== 'undefined') {
            this.bossHp = data.boss_hp;
            const hudHp = document.getElementById('hudBossHpText');
            const hudHpBar = document.getElementById('hudBossHpBar');
            const raidHp = document.getElementById('raidBossHpText');
            const bossHpBar = document.getElementById('bossHpBar');

            if (hudHp) hudHp.textContent = `${Math.round(data.boss_hp)}%`;
            if (hudHpBar) hudHpBar.style.width = `${Math.max(0, data.boss_hp)}%`;
            if (raidHp) raidHp.textContent = `${Math.round(data.boss_hp)}%`;
            if (bossHpBar) bossHpBar.style.width = `${Math.max(0, data.boss_hp)}%`;
        }
    }

    async submitTaskToServer(taskIdx, isCorrect) {
        if (!ROOM_DATA.code || ROOM_DATA.code === 'SKELD99' || ROOM_DATA.code === 'DEMO99') {
            this.handleSimulatedDamage();
            return;
        }

        try {
            const resp = await fetch(`/game/${encodeURIComponent(ROOM_DATA.code)}/submit-task`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    task_id: `task_${taskIdx + 1}`,
                    student_name: this.player.name,
                    color: this.selectedColorKey,
                    is_correct: isCorrect,
                    points: 100
                })
            });

            if (resp.ok) {
                const data = await resp.json();
                this.syncHUDWithServerData(data);
                if (this.gameChannel) {
                    this.gameChannel.whisper('amongus-sync', data);
                }
                if (data.is_victory) {
                    this.triggerVictory();
                }
            }
        } catch (e) {
            console.warn('Submit task error:', e);
        }
    }

    triggerBossAttackAnimation(attack) {
        const bossSprite = document.getElementById('bossSprite');
        const damageText = document.getElementById('bossDamageText');
        const feed = document.getElementById('raidBattleFeed');

        window.auAudio.playTaskComplete();

        // Shake Impostor Boss
        if (bossSprite) {
            bossSprite.classList.remove('boss-hit-shake');
            void bossSprite.offsetWidth;
            bossSprite.classList.add('boss-hit-shake');
        }

        // Floating Damage Text
        if (damageText) {
            damageText.textContent = `-${attack.damage || 20} HP!`;
            damageText.classList.remove('hidden');
            setTimeout(() => damageText.classList.add('hidden'), 900);
        }

        // Battle Feed Notification
        if (feed) {
            const hitPill = document.createElement('div');
            hitPill.className = 'px-4 py-1.5 rounded-full bg-slate-900/90 border border-emerald-500 text-xs font-black text-white shadow-xl flex items-center gap-2 animate-bounce';
            hitPill.innerHTML = `
                <span class="w-3 h-3 rounded-full" style="background-color: ${this.colors[attack.color || 'red']?.main || '#ef4444'}"></span>
                <span>${this.escapeHtml(attack.student_name)} MENYERANG BOSS GURU! (-${attack.damage || 20} HP)</span>
            `;
            feed.appendChild(hitPill);
            setTimeout(() => hitPill.remove(), 2500);
        }
    }

    renderProjectorCrewmates(participants) {
        const grid = document.getElementById('crewmateGrid');
        const countEl = document.getElementById('raidCrewCount');
        if (!grid) return;

        const list = participants.length > 0 ? participants : [
            { id: 1, name: this.player.name, avatar: this.selectedColorKey, tasks_done: this.tasks.filter(t => t.completed).length }
        ];

        if (countEl) countEl.textContent = list.length;

        grid.innerHTML = list.map(p => {
            const colorKey = p.avatar && this.colors[p.avatar] ? p.avatar : 'cyan';
            const col = this.colors[colorKey] || this.colors.red;
            return `
                <div class="flex flex-col items-center p-2.5 rounded-2xl bg-slate-950/80 border border-slate-800 shadow-md min-w-[90px] transition-transform hover:scale-105">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center relative shadow-sm" style="background-color: ${col.main}">
                        <span class="w-4 h-2 bg-cyan-200 rounded-full border border-black/30"></span>
                    </div>
                    <span class="text-[11px] font-black text-white mt-1.5 truncate max-w-[85px]">${this.escapeHtml(p.name)}</span>
                    <span class="text-[9px] font-mono font-bold text-emerald-400">Task: ${p.tasks_done || 0}</span>
                </div>
            `;
        }).join('');
    }

    renderMeetingCrewmates(participants) {
        const grid = document.getElementById('meetingCrewGrid');
        if (!grid) return;

        const list = participants.length > 0 ? participants : [
            { id: 1, name: this.player.name, avatar: this.selectedColorKey, score: this.totalScore }
        ];

        grid.innerHTML = list.map(p => {
            const colorKey = p.avatar && this.colors[p.avatar] ? p.avatar : 'red';
            const col = this.colors[colorKey] || this.colors.red;
            return `
                <div class="flex items-center gap-2 p-2 rounded-xl bg-slate-950/90 border border-slate-800 text-xs">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0" style="background-color: ${col.main}">
                        <span class="w-3 h-1.5 bg-cyan-200 rounded-full border border-black/30"></span>
                    </div>
                    <div class="truncate">
                        <span class="font-bold text-white block truncate leading-tight">${this.escapeHtml(p.name)}</span>
                        <span class="text-[10px] text-slate-400 font-mono">Skor: ${p.score || 0}</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    toggleProjectorView() {
        const arena = document.getElementById('projectorRaidArena');
        const txt = document.getElementById('txtToggleView');
        if (!arena) return;

        arena.classList.toggle('hidden');
        arena.classList.toggle('flex');
        const isRaid = !arena.classList.contains('hidden');
        if (txt) {
            txt.textContent = isRaid ? 'Layar Peta' : 'Layar Raid';
        }
    }

    initDemoSimulation() {
        this.participants = [
            { id: 1, name: this.player.name, avatar: this.selectedColorKey, tasks_done: 1, score: 100 },
            { id: 2, name: 'Ahmad Fauzi (7A)', avatar: 'cyan', tasks_done: 2, score: 200 },
            { id: 3, name: 'Siti Rahma (7B)', avatar: 'pink', tasks_done: 1, score: 100 },
            { id: 4, name: 'Budi Santoso (7A)', avatar: 'green', tasks_done: 2, score: 200 }
        ];
        this.renderProjectorCrewmates(this.participants);

        setInterval(() => {
            if (!this.allTasksDone() && this.bossHp > 10) {
                const randomP = this.participants[Math.floor(Math.random() * this.participants.length)];
                randomP.tasks_done += 1;
                this.bossHp = Math.max(0, this.bossHp - 15);
                this.syncHUDWithServerData({
                    progress_pct: Math.min(100, Math.round(100 - this.bossHp)),
                    boss_hp: this.bossHp
                });
                this.triggerBossAttackAnimation({
                    student_name: randomP.name,
                    color: randomP.avatar,
                    damage: 15
                });
            }
        }, 12000);
    }

    handleSimulatedDamage() {
        this.bossHp = Math.max(0, this.bossHp - 20);
        this.syncHUDWithServerData({
            progress_pct: Math.min(100, Math.round(100 - this.bossHp)),
            boss_hp: this.bossHp
        });
        this.triggerBossAttackAnimation({
            student_name: this.player.name,
            color: this.selectedColorKey,
            damage: 20
        });
    }


    // -------------------------------------------------------------------------
    // Victory Trigger
    // -------------------------------------------------------------------------
    triggerVictory() {
        window.auAudio.playVictoryFanfare();

        if (typeof confetti === 'function') {
            confetti({
                particleCount: 120,
                spread: 80,
                origin: { y: 0.6 }
            });
        }

        const modal = document.getElementById('modalVictory');
        if (!modal) return;

        const tasksEl = document.getElementById('victoryTotalTasks');
        const accEl = document.getElementById('victoryAccuracy');
        const scoreEl = document.getElementById('victoryScore');

        if (tasksEl) tasksEl.textContent = `${this.tasks.length}/${this.tasks.length}`;
        if (accEl) accEl.textContent = '100%';
        if (scoreEl) scoreEl.textContent = this.totalScore;

        modal.classList.remove('hidden');
        requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
        });
    }

    escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }
}
</script>
