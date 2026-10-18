<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Unity 3D Game Arena - SMP Islam Parung</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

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
                            emeraldDark: '#064E3B',
                            yellow: '#EAB308',
                            yellowHover: '#CA8A04',
                            dark: '#0F172A',
                            surface: '#F8FAFC'
                        }
                    }
                }
            }
        }
    </script>

    <style>
        /* Smooth Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #0f172a;
        }
        ::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }

        /* Unity Canvas Aspect & Fit */
        #unity-container {
            position: relative;
            width: 100%;
            height: 100%;
        }

        #unity-canvas {
            display: block;
            width: 100%;
            height: 100%;
            outline: none;
            cursor: default;
        }

        /* Prevent Canvas scrolling keys from bubbling up */
        #unity-canvas:focus {
            box-shadow: 0 0 0 2px #047857;
        }
    </style>
</head>
<body class="bg-slate-950 font-sans text-slate-100 antialiased min-h-screen flex flex-col justify-between selection:bg-brand-emerald selection:text-white">

    <!-- Top Arena Navigation & Controls Bar -->
    <header class="border-b border-slate-800/80 bg-slate-900/90 backdrop-blur-md sticky top-0 z-40 px-3 sm:px-6 py-2.5">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            
            <!-- Left: Back Button & Title -->
            <div class="flex items-center gap-3">
                <a href="{{ route('games.index') }}" class="min-h-[44px] min-w-[44px] px-3.5 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700/80 border border-slate-700 text-slate-200 text-xs sm:text-sm font-bold transition-all flex items-center gap-2 group active:scale-95" title="Kembali ke Pilihan Game">
                    <i data-lucide="arrow-left" class="w-4 h-4 text-slate-300 group-hover:-translate-x-0.5 transition-transform" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Pilihan Game</span>
                </a>

                <div class="h-6 w-px bg-slate-800 hidden sm:block"></div>

                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-brand-emerald to-emerald-400 flex items-center justify-center text-white shadow-sm shadow-emerald-900/40 shrink-0">
                        <i data-lucide="play" class="w-4 h-4 fill-white" aria-hidden="true"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="text-xs sm:text-sm font-black text-white tracking-tight" id="gameArenaTitle">
                                Arena Game Unity 3D
                            </h1>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[10px] font-mono font-bold uppercase tracking-wider hidden md:inline-flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                WebGL 2.0
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 hidden xs:block">SMP Islam Parung &bull; webgame engine</p>
                    </div>
                </div>
            </div>

            <!-- Right: Utility Controls (Restart, Fullscreen, Session) -->
            <div class="flex items-center gap-2">
                <!-- Status Pill -->
                <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-800/80 border border-slate-700/80 text-xs font-mono text-slate-300">
                    <span class="w-2 h-2 rounded-full bg-brand-yellow"></span>
                    <span id="fpsIndicator">60 FPS</span>
                </div>

                <!-- Restart Game Button -->
                <button type="button" id="btnRestartGame" class="min-h-[44px] min-w-[44px] px-3 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold transition-all flex items-center justify-center gap-1.5 active:scale-95" title="Muat Ulang Game">
                    <i data-lucide="rotate-ccw" class="w-4 h-4 text-slate-300" aria-hidden="true"></i>
                    <span class="hidden md:inline">Restart</span>
                </button>

                <!-- Fullscreen Toggle Button -->
                <button type="button" id="btnFullscreen" class="min-h-[44px] min-w-[44px] px-3.5 py-2 rounded-2xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold transition-all flex items-center justify-center gap-1.5 active:scale-95" title="Layar Penuh">
                    <i data-lucide="maximize" id="fullscreenIcon" class="w-4 h-4 text-brand-yellow" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Layar Penuh</span>
                </button>

                <!-- Buat Sesi Kuis Button -->
                <a href="{{ route('sessions.index') }}" class="min-h-[44px] px-4 py-2 rounded-2xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold transition-all flex items-center gap-2 shadow-sm active:scale-95">
                    <i data-lucide="cast" class="w-4 h-4" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Kelola Sesi Kuis</span>
                </a>
            </div>

        </div>
    </header>

    <!-- Main Game Theater Arena Area -->
    <main class="flex-grow flex flex-col justify-center items-center p-2 sm:p-4 md:p-6 w-full max-w-7xl mx-auto">
        
        <!-- Unity Warning / Banner Container -->
        <div id="unity-warning" class="w-full mb-3 hidden"></div>

        <!-- Unity Canvas & Loading Stage Box -->
        <div id="unity-stage-container" class="w-full max-w-5xl bg-slate-900 rounded-3xl border border-slate-800 shadow-2xl relative overflow-hidden flex flex-col items-center justify-center aspect-[16/10] sm:aspect-[16/10] max-h-[75vh]">
            
            <div id="unity-container" class="w-full h-full relative flex items-center justify-center">
                <!-- Unity WebGL Canvas -->
                <canvas id="unity-canvas" width="960" height="600" tabindex="-1" class="rounded-2xl"></canvas>

                <!-- Custom Modern Loading Screen (Skiper UI + M3 Design) -->
                <div id="unity-loading-container" class="absolute inset-0 bg-slate-950/95 backdrop-blur-md flex flex-col items-center justify-center p-6 z-20 transition-opacity duration-500">
                    
                    <div class="max-w-md w-full text-center space-y-6">
                        
                        <!-- Animated Brand Logo Badge -->
                        <div class="relative mx-auto w-20 h-20">
                            <div class="absolute inset-0 rounded-3xl bg-brand-emerald/30 animate-ping"></div>
                            <div class="relative w-20 h-20 rounded-3xl bg-gradient-to-tr from-brand-emerald to-emerald-500 border border-emerald-400/50 flex items-center justify-center shadow-xl shadow-emerald-950">
                                <i data-lucide="box" class="w-10 h-10 text-white" aria-hidden="true"></i>
                            </div>
                        </div>

                        <!-- Title & Status -->
                        <div class="space-y-1.5">
                            <h2 class="text-lg sm:text-xl font-black text-white tracking-tight">
                                Memuat Game Unity 3D
                            </h2>
                            <p class="text-xs text-slate-400" id="loadingStatusText">
                                Menyiapkan engine WebGL & WebAssembly...
                            </p>
                        </div>

                        <!-- Progress Bar Container -->
                        <div class="space-y-2">
                            <div class="w-full bg-slate-800/90 rounded-full h-3 p-0.5 border border-slate-700/80 overflow-hidden shadow-inner">
                                <div id="unity-progress-bar-full" class="bg-gradient-to-r from-brand-emerald via-emerald-400 to-brand-yellow h-full rounded-full transition-all duration-300 ease-out w-0 shadow-sm"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] font-mono text-slate-400 px-1">
                                <span id="downloadSizeInfo">Mengunduh aset WebGL...</span>
                                <span id="progressPercentage" class="font-bold text-emerald-400">0%</span>
                            </div>
                        </div>

                        <!-- First-time Load Note -->
                        <div class="p-3 bg-slate-900/80 border border-slate-800 rounded-2xl text-[11px] text-slate-400 text-left flex items-start gap-2.5">
                            <i data-lucide="info" class="w-4 h-4 text-brand-yellow shrink-0 mt-0.5" aria-hidden="true"></i>
                            <p class="leading-relaxed">
                                Pemuatan pertama mengunduh berkas WebGL (~78 MB). Setelah selesai, browser akan meng-cache aset untuk peluncuran instan di masa mendatang.
                            </p>
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <!-- Controls Guide & Information Bento Bar -->
        <div class="w-full max-w-5xl grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
            
            <!-- Bento 1: Keyboard & Touch Controls -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800/90 p-4 space-y-2.5">
                <div class="flex items-center gap-2 text-xs font-black text-white">
                    <i data-lucide="command" class="w-4 h-4 text-emerald-400" aria-hidden="true"></i>
                    <span>Panduan Kontrol Pemain</span>
                </div>
                <div class="space-y-1.5 text-xs text-slate-300">
                    <div class="flex items-center justify-between py-1 border-b border-slate-800">
                        <span class="text-slate-400">Navigasi / Gerak:</span>
                        <span class="font-mono font-bold text-white bg-slate-800 px-2 py-0.5 rounded text-[11px]">W A S D / Panah</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-800">
                        <span class="text-slate-400">Aksi / Lompat:</span>
                        <span class="font-mono font-bold text-white bg-slate-800 px-2 py-0.5 rounded text-[11px]">Spasi / Enter</span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-400">Interaksi / Pilih:</span>
                        <span class="font-mono font-bold text-white bg-slate-800 px-2 py-0.5 rounded text-[11px]">Klik Kiri / Sentuh</span>
                    </div>
                </div>
            </div>

            <!-- Bento 2: Engine & Display Specs -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800/90 p-4 space-y-2.5">
                <div class="flex items-center gap-2 text-xs font-black text-white">
                    <i data-lucide="cpu" class="w-4 h-4 text-brand-yellow" aria-hidden="true"></i>
                    <span>Spesifikasi Engine WebGL</span>
                </div>
                <div class="space-y-1.5 text-xs text-slate-300">
                    <div class="flex items-center justify-between py-1 border-b border-slate-800">
                        <span class="text-slate-400">Engine Build:</span>
                        <span class="font-mono text-emerald-400 font-bold text-[11px]">Unity WebGL 2.0</span>
                    </div>
                    <div class="flex items-center justify-between py-1 border-b border-slate-800">
                        <span class="text-slate-400">Arsitektur:</span>
                        <span class="font-mono text-slate-300 font-bold text-[11px]">WebAssembly (WASM)</span>
                    </div>
                    <div class="flex items-center justify-between py-1">
                        <span class="text-slate-400">Resolusi Canvas:</span>
                        <span class="font-mono text-slate-300 font-bold text-[11px]">960 × 600 px (Dinamis)</span>
                    </div>
                </div>
            </div>

            <!-- Bento 3: Informasi Kuis Kelas -->
            <div class="bg-slate-900/80 rounded-2xl border border-slate-800/90 p-4 space-y-2.5 flex flex-col justify-between">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-xs font-black text-white">
                        <i data-lucide="circle-check" class="w-4 h-4 text-emerald-400" aria-hidden="true"></i>
                        <span>Status Integrasi Kuis</span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Aset game Unity telah siap berjalan di browser. Alur bank soal kuis dan layar proyektor dapat diaktifkan melalui menu Sesi Kuis.
                    </p>
                </div>
                <div class="pt-2">
                    <a href="{{ route('games.index') }}" class="w-full py-2 px-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 border border-slate-700">
                        <i data-lucide="layout-grid" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Ganti Mode Permainan Lain</span>
                    </a>
                </div>
            </div>

        </div>

    </main>

    <!-- Bottom Footer Status Bar -->
    <footer class="border-t border-slate-800/80 bg-slate-900/90 px-4 py-2.5 text-center text-slate-500 text-xs">
        <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} SMP Islam Parung &bull; Portal Kuis & Game Edukasi Interaktif</span>
            <div class="flex items-center gap-3 text-[11px]">
                <span class="text-slate-400">Multiplayer Ready</span>
                <span>&bull;</span>
                <span class="text-slate-400">Responsive WebGL Engine</span>
            </div>
        </div>
    </footer>

    <!-- Pure Vanilla JS: Unity WebGL Loader & Controls Integration -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Lucide Icons Initialization
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // URL Param Title Dynamic Set
            const urlParams = new URLSearchParams(window.location.search);
            const gameTitleParam = urlParams.get('title') || urlParams.get('game');
            if (gameTitleParam) {
                const titleEl = document.getElementById('gameArenaTitle');
                if (titleEl) {
                    titleEl.textContent = gameTitleParam.replace(/_/g, ' ');
                }
            }

            const canvas = document.querySelector("#unity-canvas");
            const loadingContainer = document.querySelector("#unity-loading-container");
            const progressBarFull = document.querySelector("#unity-progress-bar-full");
            const progressPercentage = document.querySelector("#progressPercentage");
            const loadingStatusText = document.querySelector("#loadingStatusText");
            const downloadSizeInfo = document.querySelector("#downloadSizeInfo");
            const warningBanner = document.querySelector("#unity-warning");
            const btnFullscreen = document.querySelector("#btnFullscreen");
            const btnRestart = document.querySelector("#btnRestartGame");
            const stageContainer = document.querySelector("#unity-stage-container");

            let unityInstanceRef = null;

            // Unity Banner Notification System (Toast Style)
            function unityShowBanner(msg, type) {
                function updateBannerVisibility() {
                    warningBanner.style.display = warningBanner.children.length ? 'block' : 'none';
                }
                const div = document.createElement('div');
                div.className = `p-3 rounded-2xl text-xs font-bold mb-2 flex items-center justify-between shadow-lg ${
                    type === 'error' ? 'bg-rose-950/90 border border-rose-800 text-rose-200' : 'bg-amber-950/90 border border-amber-800 text-amber-200'
                }`;
                div.innerHTML = `<span>${msg}</span><button type="button" class="px-2 py-0.5 rounded bg-black/20 text-white">&times;</button>`;
                
                div.querySelector('button').onclick = () => {
                    warningBanner.removeChild(div);
                    updateBannerVisibility();
                };

                warningBanner.appendChild(div);
                updateBannerVisibility();

                if (type !== 'error') {
                    setTimeout(() => {
                        if (div.parentNode === warningBanner) {
                            warningBanner.removeChild(div);
                            updateBannerVisibility();
                        }
                    }, 6000);
                }
            }

            // Unity WebGL Build Configuration
            const buildUrl = "{{ asset('gameunity/Build') }}";
            const loaderUrl = buildUrl + "/webgl-build.loader.js";
            
            const config = {
                arguments: [],
                dataUrl: buildUrl + "/webgl-build.data",
                frameworkUrl: buildUrl + "/webgl-build.framework.js",
                codeUrl: buildUrl + "/webgl-build.wasm",
                streamingAssetsUrl: "{{ asset('gameunity/StreamingAssets') }}",
                fullscreenElementID: "unity-stage-container",
                companyName: "SMP Islam Parung",
                productName: "webgame",
                productVersion: "1.0",
                showBanner: unityShowBanner,
            };

            // Responsive Canvas Setup
            if (/iPhone|iPad|iPod|Android/i.test(navigator.userAgent)) {
                // Mobile Device Tweaks
                config.devicePixelRatio = 1; // Optimal performance on mobile
                canvas.style.width = "100%";
                canvas.style.height = "100%";
            } else {
                // Desktop Tweaks
                canvas.style.width = "100%";
                canvas.style.height = "100%";
            }

            // Click on canvas to gain focus without scrolling
            canvas.addEventListener('click', () => {
                canvas.focus();
            });

            // Prevent arrow keys and space from scrolling the browser window when playing
            window.addEventListener('keydown', (e) => {
                if (document.activeElement === canvas && ['Space', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.code)) {
                    e.preventDefault();
                }
            });

            // Dynamically Inject Unity Loader Script
            const script = document.createElement("script");
            script.src = loaderUrl;
            script.onload = () => {
                if (typeof createUnityInstance !== 'function') {
                    loadingStatusText.textContent = "Gagal memuat instance Unity. Periksa koneksi berkas.";
                    return;
                }

                loadingStatusText.textContent = "Mengunduh data dan kode WebAssembly...";

                createUnityInstance(canvas, config, (progress) => {
                    const percent = Math.min(Math.round(progress * 100), 100);
                    progressBarFull.style.width = percent + "%";
                    progressPercentage.textContent = percent + "%";

                    if (percent < 40) {
                        loadingStatusText.textContent = "Mengunduh modul WebGL...";
                        downloadSizeInfo.textContent = `Aset: ~${Math.round(percent * 0.78)} MB / 78 MB`;
                    } else if (percent < 90) {
                        loadingStatusText.textContent = "Memproses WebAssembly & kompilasi grafis 3D...";
                        downloadSizeInfo.textContent = `Aset: ~${Math.round(percent * 0.78)} MB / 78 MB`;
                    } else if (percent < 100) {
                        loadingStatusText.textContent = "Menginisialisasi Game Arena...";
                        downloadSizeInfo.textContent = "Hampir selesai...";
                    } else {
                        loadingStatusText.textContent = "Siap dimainkan!";
                        downloadSizeInfo.textContent = "100% Selesai";
                    }

                    if (progress >= 1) {
                        setTimeout(() => {
                            loadingContainer.style.opacity = '0';
                            setTimeout(() => {
                                loadingContainer.style.display = 'none';
                                canvas.focus();
                            }, 500);
                        }, 600);
                    }
                }).then((unityInstance) => {
                    unityInstanceRef = unityInstance;

                    // Fullscreen Button Action
                    btnFullscreen?.addEventListener('click', () => {
                        if (typeof unityInstance.SetFullscreen === 'function') {
                            unityInstance.SetFullscreen(1);
                        } else if (stageContainer.requestFullscreen) {
                            stageContainer.requestFullscreen();
                        }
                    });

                    // Restart Button Action
                    btnRestart?.addEventListener('click', () => {
                        if (confirm('Apakah Anda ingin memuat ulang game arena?')) {
                            window.location.reload();
                        }
                    });

                }).catch((message) => {
                    unityShowBanner("Terjadi kendala saat memuat engine Unity: " + message, "error");
                    loadingStatusText.textContent = "Pemuatan gagal: " + message;
                });
            };

            script.onerror = () => {
                unityShowBanner("Tidak dapat memuat loader script Unity. Pastikan berkas tersedia di public/gameunity.", "error");
                loadingStatusText.textContent = "Gagal memuat berkas loader.";
            };

            document.body.appendChild(script);
        });
    </script>
</body>
</html>
