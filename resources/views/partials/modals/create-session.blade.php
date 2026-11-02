@php
    $modalUser = Auth::user();
    $activeTeacherSession = null;
    if ($modalUser && $modalUser->role !== 'admin') {
        $activeTeacherSession = \App\Models\GameSession::where('user_id', $modalUser->id)
            ->whereIn('status', ['waiting', 'playing'])
            ->latest()
            ->first();
    }
@endphp

<!-- Modal Buat Sesi Kuis / Game (Material 3 & Skiper UI Dialog) -->
<div id="modalSesi" class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="modalSesiTitle">
    <!-- Backdrop Blur -->
    <div class="modalBackdrop fixed inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    
    <!-- Modal Card Container -->
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl mx-auto relative z-10 transform scale-95 transition-transform duration-300 overflow-hidden border border-slate-100 max-h-[90vh] flex flex-col my-auto" id="modalSesiCard">
        
        <!-- Header Modal -->
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                    <i data-lucide="circle-play" class="w-5 h-5 text-emerald-700 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 id="modalSesiTitle" class="text-base sm:text-lg font-black text-slate-900 leading-tight">
                        Mulai Sesi: Kuis atau Game
                    </h3>
                    <p class="text-xs text-slate-500">Pilih format evaluasi untuk siswa di kelas</p>
                </div>
            </div>
            
            <button type="button" class="btnTutupModal btnTutupModalSesi min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors bg-white hover:bg-slate-100 rounded-xl border border-slate-200" aria-label="Tutup jendela">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>

        @if($activeTeacherSession)
            <!-- Peringatan: Guru hanya boleh 1 sesi aktif -->
            <div class="mx-6 mt-6 p-4 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 space-y-3">
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-xl bg-amber-200 text-amber-800 shrink-0">
                        <i data-lucide="triangle-alert" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-amber-900">Anda Sedang Memiliki 1 Sesi Aktif</p>
                        <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">
                            Agar tidak membingungkan murid, guru hanya dapat menjalankan <strong>1 sesi kuis dalam satu waktu</strong>.
                            Sesi Anda saat ini: <strong>{{ $activeTeacherSession->quiz_title }}</strong> (PIN: <span class="font-mono font-black text-brand-emerald bg-white px-2 py-0.5 rounded border border-amber-300">{{ $activeTeacherSession->room_code }}</span>).
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-amber-200/80">
                    <a href="{{ route('session.lobby', $activeTeacherSession->room_code) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-bold rounded-xl transition-all shadow-xs active:scale-95">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        <span>Buka Lobi Sesi Ini</span>
                    </a>
                    <form action="{{ route('session.close', $activeTeacherSession->room_code) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menutup sesi aktif ini?')" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold rounded-xl transition-all active:scale-95">
                            <i data-lucide="circle-x" class="w-3.5 h-3.5"></i>
                            <span>Tutup Sesi Sebelumnya</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Form Body -->
        <form action="{{ route('session.store') }}" method="POST" class="flex flex-col flex-1 overflow-hidden min-h-0 {{ $activeTeacherSession ? 'opacity-50 pointer-events-none' : '' }}" id="formCreateSession">
            @csrf
            
            <!-- Scrollable Content Area -->
            <div class="p-6 sm:p-7 space-y-6 overflow-y-auto flex-1 min-h-0">
            
            <!-- 1. Pilihan Format Sesi: Kuis Interaktif vs Game Metaverse (rulesgame.md) -->
            <div class="space-y-2">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    1. Format Sesi Utama
                </span>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Format A: Kuis Interaktif Kahoot-Style -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="session_type" value="kuis" id="radioTypeKuis" class="peer sr-only" checked>
                        <div class="p-4 rounded-2xl border-2 border-slate-200 peer-checked:border-brand-emerald peer-checked:bg-emerald-50/60 transition-all hover:border-slate-300 flex flex-col justify-between min-h-[110px] shadow-xs">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                                    <i data-lucide="tv" class="w-5 h-5" aria-hidden="true"></i>
                                </div>
                                <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 text-brand-emerald">
                                    Layar Bersama
                                </span>
                            </div>
                            <div>
                                <span class="block text-sm font-extrabold text-slate-900 peer-checked:text-brand-emerald">
                                    Format Kuis (Kahoot Style)
                                </span>
                                <span class="text-[11px] text-slate-500 line-clamp-2 mt-0.5 leading-snug">
                                    Soal di proyektor, tombol ABCD di HP siswa + AI privat saat salah.
                                </span>
                            </div>
                        </div>
                    </label>

                    <!-- Format B: Game Interaktif (Metaverse / 2D Avatar) -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="session_type" value="game" id="radioTypeGame" class="peer sr-only">
                        <div class="p-4 rounded-2xl border-2 border-slate-200 peer-checked:border-brand-yellow peer-checked:bg-yellow-50/60 transition-all hover:border-slate-300 flex flex-col justify-between min-h-[110px] shadow-xs">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-amber-100 text-yellow-800 flex items-center justify-center">
                                    <i data-lucide="crosshair" class="w-5 h-5" aria-hidden="true"></i>
                                </div>
                                <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-brand-yellow text-slate-950">
                                    Gameplay 2D
                                </span>
                            </div>
                            <div>
                                <span class="block text-sm font-extrabold text-slate-900 peer-checked:text-yellow-800">
                                    Format Game (Avatar 2D)
                                </span>
                                <span class="text-[11px] text-slate-500 line-clamp-2 mt-0.5 leading-snug">
                                    Murid menggerakkan karakter di dunia game sambil memecahkan pos kuis.
                                </span>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 1B. Sub-Pilihan Game & Tema (Hanya muncul jika Format Game dipilih) -->
            <div id="gameDetailsSection" class="hidden space-y-4 p-4 sm:p-5 rounded-2xl bg-amber-50/50 border border-yellow-200/80 transition-all">
                <!-- Hidden inputs for backend form submission -->
                <input type="hidden" id="select_game_key" name="game_key" value="taman_bermain">
                <input type="hidden" id="select_game_theme" name="game_theme" value="taman_sekolah">

                <!-- Header & Segmented Pill Switcher -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-yellow-200/70">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-black uppercase tracking-wider text-yellow-950">
                                Pilih Arena Game Edukasi
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-yellow-200/80 text-yellow-900" id="badgeActiveCategory">
                                Mode Individu
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">Game individu dan kelompok terpisah sesuai mode pembelajaran</p>
                    </div>

                    <!-- Segmented Switcher Tab: Individu vs Kelompok -->
                    <div class="inline-flex p-1 bg-amber-100/90 rounded-xl border border-yellow-300/70 gap-1 shrink-0 self-start sm:self-auto" role="tablist" aria-label="Kategori Game">
                        <button type="button" id="tabBtnIndividu" role="tab" aria-selected="true" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition-all flex items-center gap-1.5 bg-brand-emerald text-white shadow-xs">
                            <i data-lucide="user" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Individu (10)</span>
                        </button>
                        <button type="button" id="tabBtnKelompok" role="tab" aria-selected="false" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition-all flex items-center gap-1.5 text-slate-700 hover:text-slate-900 hover:bg-white/60">
                            <i data-lucide="users" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Kelompok (8)</span>
                        </button>
                    </div>
                </div>

                <!-- 1. Container Game Individu (10 Games) -->
                <div id="containerGameIndividu" class="space-y-2">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>Pilih salah satu game personal murid:</span>
                        <span class="text-[10px] font-bold text-brand-emerald bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">1 Siswa 1 HP</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3 max-h-[300px] overflow-y-auto p-1 rounded-xl">
                        <!-- Card: Taman Bermain (Default Active) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-brand-emerald bg-emerald-50/60 ring-2 ring-brand-emerald/20 shadow-xs cursor-pointer transition-all flex flex-col group select-none hover:shadow-md" data-game-key="taman_bermain" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-taman-kuis/tema_sekolah/preview_contoh_scene.png') }}" alt="Taman Bermain Kuis" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🎪 Eksplorasi</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white flex items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Taman Bermain 2D</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Eksplorasi Taman & Pos Soal</div>
                            </div>
                        </div>

                        <!-- Card: Labirin Kuis -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="labirin" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-labirin-kuis/tema/preview_taman.png') }}" alt="Labirin Kuis" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🧩 Dungeon</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Labirin Kuis 2D</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Peti Harta & Gerbang Kuis</div>
                            </div>
                        </div>

                        <!-- Card: Block Blast -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="block_blast" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('images/games/block_blast.png') }}" alt="Block Blast" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-amber-300">🧩 Puzzle Balok</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Block Blast</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Susun Balok & Kuis 10x Blast</div>
                            </div>
                        </div>

                        <!-- Card: Petualangan Sekolah 2D (School Quest RPG) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="rpg_sekolah" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('assets/school_rpg/school_map.png') }}" alt="Petualangan Sekolah RPG" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-amber-300">🏫 RPG 2D</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Petualangan Sekolah 2D</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Eksplorasi Map & Pos Kuis</div>
                            </div>
                        </div>

                        <!-- Card: Balap Lari 2D (Speed Runner) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="balap_lari" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('images/games/balap_lari.png') }}" alt="Balap Lari 2D" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">⚡ Speed Runner</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Balap Lari 2D</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Sprint Tartan & Lompat Rintangan</div>
                            </div>
                        </div>

                        <!-- Card: Ular Tangga Kuis 2D -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="ular_tangga" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('images/games/ular_tangga.png') }}" alt="Ular Tangga Kuis 2D" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🐍 Tangga & Task</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Ular Tangga Kuis</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Soal di Tangga, Kotak Task & Gerbang Finish</div>
                            </div>
                        </div>

                        <!-- Card: Lantai Runtuh (Quiz Royale) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="lantai_runtuh" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('images/games/lantai_runtuh.png') }}" alt="Lantai Runtuh Royale" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🕳️ Quiz Royale</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Lantai Runtuh Royale</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Injak Zona Benar Sebelum Runtuh</div>
                            </div>
                        </div>

                        <!-- Card: Lompat Cerdas (Tower Jump) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="tower_jump" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('images/games/tower_jump.png') }}" alt="Lompat Cerdas Tower" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🏰 Tower Jump</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Lompat Cerdas Tower</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Lompat Platform & Buku Kuis</div>
                            </div>
                        </div>

                        <!-- Card: Tebak Angka 3D (Guess Quiz 3D) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="tebak_angka" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('images/games/tebak_angka.png') }}" alt="Tebak Angka 3D" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🎲 Kelas 3D WebGL</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Tebak Angka 3D</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Duel 1v1 Papan 100 & Kuis Bonus</div>
                            </div>
                        </div>

                        <!-- Card: Tebak Gambar RPG (Guess Pic RPG) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="tebak_gambar" data-mode="individu">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-900 relative mb-1.5">
                                <img src="{{ asset('images/games/tebak_gambar.png') }}" alt="Tebak Gambar RPG" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🗺️ Petualangan 2D</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Tebak Gambar RPG</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Dunia Multi-Area & Kotak Misteri</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Container Game Kelompok (6 Games) -->
                <div id="containerGameKelompok" class="hidden space-y-2">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>Pilih salah satu game tim metaverse:</span>
                        <span class="text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-200">Adu Tim / Kelompok</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3 max-h-[300px] overflow-y-auto p-1 rounded-xl">
                        <!-- Card: Arena Zona Kelompok -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="arena" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-kelompok-games/preview_arena.png') }}" alt="Arena Zona Kelompok" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🚩 4 Kuadran</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Arena Zona Kelompok</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Lari ke Zona A/B/C/D Tim</div>
                            </div>
                        </div>

                        <!-- Card: Labirin Kelompok -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="kelompok_labirin" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-kelompok-games/preview_labirin.png') }}" alt="Labirin Kelompok" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🏰 Labirin Tim</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Labirin Kelompok</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Injak Tombol & Jawab Tim</div>
                            </div>
                        </div>

                        <!-- Card: Rebut Wilayah -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="rebut" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-kelompok-games/preview_rebut.png') }}" alt="Rebut Wilayah" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">⚔️ Kuasai Pos</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Rebut Wilayah</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Kuasai 5 Pos Soal Kelompok</div>
                            </div>
                        </div>

                        <!-- Card: Kepingan Kata -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="kata" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-kelompok-games/preview_kata.png') }}" alt="Kepingan Kata" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🔤 Susun Kata</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Kepingan Kata</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Kumpul Huruf & Tebak Kata</div>
                            </div>
                        </div>

                        <!-- Card: Estafet Kuis -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="estafet" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-kelompok-games/preview_estafet.png') }}" alt="Estafet Kuis" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🏃 Estafet</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Estafet Kuis</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Lari Bergantian & 50:50</div>
                            </div>
                        </div>

                        <!-- Card: Battle Tarik Tambang -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="tarik_tambang" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-kelompok-games/preview_tarik_tambang.png') }}" alt="Battle Tarik Tambang" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🪢 Merah vs Biru</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Tarik Tambang Kuis</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Tug of War Realtime Tim</div>
                            </div>
                        </div>

                        <!-- Card: Balap Perahu Beregu (Regatta) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="balap_perahu" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('images/games/balap_perahu.png') }}" alt="Balap Perahu Beregu" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🚣 4 Tim Perahu</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Balap Perahu Beregu</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Regatta Dragon Boat Real-time</div>
                            </div>
                        </div>

                        <!-- Card: Benteng Kuis (Capture The Flag) -->
                        <div class="game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-game-key="benteng_kuis" data-mode="pvp_kelompok">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('images/games/benteng_kuis.png') }}" alt="Benteng Kuis Kelompok" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded-md bg-slate-900/70 backdrop-blur-xs text-[9px] font-bold text-white">🏰 10 Pos Benteng</span>
                                <div class="card-check-badge absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-blue-600 text-white hidden items-center justify-center shadow-md">
                                    <i data-lucide="check" class="w-3 h-3 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5 flex-1 flex flex-col justify-between">
                                <div class="text-xs font-black text-slate-900 leading-tight line-clamp-1">Benteng Kuis Kelompok</div>
                                <div class="text-[10px] text-slate-500 line-clamp-1 mt-0.5">Adu Cepat Markas & Estafet Jawab</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Theme Selection Card Section (Muncul jika game terpilih memiliki tema: taman_bermain atau labirin) -->
                <div id="gameThemeCardSection" class="pt-3 border-t border-yellow-200/70 space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold uppercase tracking-wider text-yellow-900">
                            Pilih Tema Peta Permainan
                        </label>
                        <span class="text-[10px] text-slate-500">Visual lingkungan dalam game</span>
                    </div>

                    <!-- Theme Cards for Taman Bermain -->
                    <div id="themeCardsTamanBermain" class="grid grid-cols-2 gap-2.5">
                        <div class="theme-card-item relative p-2 rounded-2xl border-2 border-brand-emerald bg-emerald-50/60 ring-2 ring-brand-emerald/20 shadow-xs cursor-pointer transition-all flex flex-col group select-none hover:shadow-md" data-theme-key="taman_sekolah">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-taman-kuis/tema_sekolah/preview_contoh_scene.png') }}" alt="Sekolah SMP" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <div class="theme-check-badge absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-brand-emerald text-white flex items-center justify-center shadow">
                                    <i data-lucide="check" class="w-2.5 h-2.5 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5">
                                <span class="block text-xs font-extrabold text-slate-900 leading-tight line-clamp-1">Sekolah SMP</span>
                                <span class="block text-[10px] text-slate-500 line-clamp-1">Ruang Kelas & Lapangan</span>
                            </div>
                        </div>

                        <div class="theme-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-theme-key="taman_pantai">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-taman-kuis/tema_pantai/preview_contoh_scene.png') }}" alt="Pantai Tropis" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <div class="theme-check-badge absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow">
                                    <i data-lucide="check" class="w-2.5 h-2.5 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5">
                                <span class="block text-xs font-extrabold text-slate-900 leading-tight line-clamp-1">Pantai Tropis</span>
                                <span class="block text-[10px] text-slate-500 line-clamp-1">Pesisir & Pohon Kelapa</span>
                            </div>
                        </div>
                    </div>

                    <!-- Theme Cards for Labirin -->
                    <div id="themeCardsLabirin" class="hidden grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div class="theme-card-item relative p-2 rounded-2xl border-2 border-brand-emerald bg-emerald-50/60 ring-2 ring-brand-emerald/20 shadow-xs cursor-pointer transition-all flex flex-col group select-none hover:shadow-md" data-theme-key="taman">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-labirin-kuis/tema/preview_taman.png') }}" alt="Taman Misterius" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <div class="theme-check-badge absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-brand-emerald text-white flex items-center justify-center shadow">
                                    <i data-lucide="check" class="w-2.5 h-2.5 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5">
                                <span class="block text-xs font-extrabold text-slate-900 leading-tight line-clamp-1">Taman Misterius</span>
                                <span class="block text-[10px] text-slate-500 line-clamp-1">Semak & Labirin Hijau</span>
                            </div>
                        </div>

                        <div class="theme-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-theme-key="kastil">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-labirin-kuis/tema/preview_kastil.png') }}" alt="Kastil Kuno" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <div class="theme-check-badge absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow">
                                    <i data-lucide="check" class="w-2.5 h-2.5 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5">
                                <span class="block text-xs font-extrabold text-slate-900 leading-tight line-clamp-1">Kastil Kuno</span>
                                <span class="block text-[10px] text-slate-500 line-clamp-1">Dungeon & Obor Batu</span>
                            </div>
                        </div>

                        <div class="theme-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-theme-key="es">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-labirin-kuis/tema/preview_es.png') }}" alt="Labirin Es" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <div class="theme-check-badge absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow">
                                    <i data-lucide="check" class="w-2.5 h-2.5 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5">
                                <span class="block text-xs font-extrabold text-slate-900 leading-tight line-clamp-1">Labirin Es</span>
                                <span class="block text-[10px] text-slate-500 line-clamp-1">Salju & Es Abadi</span>
                            </div>
                        </div>

                        <div class="theme-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md" data-theme-key="gua">
                            <div class="w-full aspect-[16/10] rounded-xl overflow-hidden bg-slate-100 relative mb-1.5">
                                <img src="{{ asset('asset-labirin-kuis/tema/preview_gua.png') }}" alt="Gua Kristal" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                <div class="theme-check-badge absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-brand-emerald text-white hidden items-center justify-center shadow">
                                    <i data-lucide="check" class="w-2.5 h-2.5 stroke-[3]" aria-hidden="true"></i>
                                </div>
                            </div>
                            <div class="px-0.5">
                                <span class="block text-xs font-extrabold text-slate-900 leading-tight line-clamp-1">Gua Kristal</span>
                                <span class="block text-[10px] text-slate-500 line-clamp-1">Kristal Magis Biru</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Target Kelas / Rombel Siswa -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label for="modal_class_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        2. Target Kelas / Rombel
                    </label>
                    @if((Auth::user()->role ?? '') === 'admin')
                        <a href="{{ route('admin.classrooms.index') }}" target="_blank" class="text-[11px] font-bold text-brand-emerald hover:underline inline-flex items-center gap-1">
                            <i data-lucide="settings" class="w-3 h-3" aria-hidden="true"></i>
                            <span>Kelola Kelas</span>
                        </a>
                    @endif
                </div>
                
                @php
                    $availableClassrooms = \App\Models\Classroom::where('is_active', true)->orderBy('level')->orderBy('name')->get();
                    $classroomsByLevel = $availableClassrooms->groupBy('level');
                @endphp

                <div class="custom-select-wrapper relative">
                    <select id="modal_class_name" name="class_name" class="peer w-full min-h-[48px] px-4 py-3 pr-10 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-50 transition-all cursor-pointer appearance-none" required>
                        <option value="" disabled selected>-- Pilih kelas yang sedang diajar --</option>
                        @forelse($classroomsByLevel as $level => $classes)
                            <optgroup label="Tingkat {{ $level }} SMP">
                                @foreach($classes as $c)
                                    <option value="{{ $c->name }}">Kelas {{ $c->name }} {{ $c->description ? '('.$c->description.')' : '' }}</option>
                                @endforeach
                            </optgroup>
                        @empty
                            <option value="7A">Kelas 7A</option>
                            <option value="7B">Kelas 7B</option>
                            <option value="8A">Kelas 8A</option>
                            <option value="8B">Kelas 8B</option>
                            <option value="9A">Kelas 9A</option>
                        @endforelse
                        <option value="custom">✍️ Ketik Nama Kelas Lainnya...</option>
                    </select>
                    <span class="select-chevron text-slate-400">
                        <i data-lucide="chevron-down" class="w-4 h-4" aria-hidden="true"></i>
                    </span>
                </div>

                <!-- Input Teks Manual jika guru memilih opsi Ketik Nama Kelas Lainnya -->
                <div id="wrapperCustomClassName" class="hidden mt-2 space-y-1">
                    <input 
                        type="text" 
                        id="inputCustomClassName" 
                        placeholder="Ketik nama kelas (contoh: 7-Tahfidz, 8-Akselerasi)..." 
                        class="w-full min-h-[44px] px-4 py-2 bg-amber-50/70 border-2 border-amber-300 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-50 transition-all"
                    >
                    <p class="text-[10px] text-amber-700 font-medium">Ketik nama kelas secara manual untuk sesi ini.</p>
                </div>
            </div>

            <!-- 3. Pilih Bank Soal -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label for="modal_quiz_title" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        3. Paket Bank Soal
                    </label>
                    <a href="{{ route('quiz.create') }}" class="text-[11px] font-bold text-brand-emerald hover:underline inline-flex items-center gap-1">
                        <i data-lucide="plus" class="w-3 h-3" aria-hidden="true"></i>
                        <span>Buat Paket Baru</span>
                    </a>
                </div>
                <div class="custom-select-wrapper relative">
                    <select id="modal_quiz_title" name="quiz_title" onchange="const opt = this.options[this.selectedIndex]; document.getElementById('modal_hidden_quiz_id').value = opt ? (opt.getAttribute('data-quiz-id') || '') : '';" class="peer w-full min-h-[48px] px-4 py-3 pr-10 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-50 transition-all cursor-pointer appearance-none" required>
                        @php
                            $availableQuizzes = \App\Models\Quiz::withCount('questions')->orderBy('title')->get();
                        @endphp
                        <option value="" disabled selected>-- Pilih paket soal yang akan diujikan --</option>
                        @forelse($availableQuizzes as $qItem)
                            <option value="{{ $qItem->title }}" data-quiz-id="{{ $qItem->id }}">
                                {{ $qItem->title }} ({{ $qItem->questions_count }} Soal &bull; {{ ucfirst($qItem->difficulty) }})
                            </option>
                        @empty
                            <option value="Matematika Dasar Kelas 7 - Bilangan Bulat">Matematika Dasar Kelas 7 - Bilangan Bulat (15 Soal &bull; AI Feedback Ready)</option>
                            <option value="IPA Terpadu - Sistem Peredaran Darah">IPA Terpadu - Sistem Peredaran Darah (20 Soal &bull; AI Feedback Ready)</option>
                        @endforelse
                    </select>
                    <input type="hidden" name="quiz_id" id="modal_hidden_quiz_id" value="">
                    <span class="select-chevron text-slate-400">
                        <i data-lucide="chevron-down" class="w-4 h-4" aria-hidden="true"></i>
                    </span>
                </div>
            </div>

            <!-- 4. Mode Partisipasi Kelas -->
            <div class="space-y-2">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    4. Mode Partisipasi Murid
                </span>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Individu -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="mode" value="individu" id="radioModeIndividu" class="peer sr-only" checked>
                        <div class="p-3 text-center rounded-2xl border-2 border-slate-200 peer-checked:border-brand-emerald peer-checked:bg-emerald-50/70 transition-all hover:border-slate-300 flex flex-col items-center justify-center min-h-[96px]">
                            <div class="w-8 h-8 rounded-xl bg-slate-100 peer-checked:bg-brand-emerald text-slate-600 peer-checked:text-white flex items-center justify-center mb-1.5 transition-colors">
                                <i data-lucide="user" class="w-4 h-4" aria-hidden="true"></i>
                            </div>
                            <span class="block text-xs font-black text-slate-800 peer-checked:text-brand-emerald">Individu</span>
                            <span class="text-[10px] text-slate-400">1 Siswa 1 HP (Klasemen Personal)</span>
                        </div>
                    </label>

                    <!-- Kelompok -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="mode" value="pvp_kelompok" id="radioModeKelompok" class="peer sr-only">
                        <div class="p-3 text-center rounded-2xl border-2 border-slate-200 peer-checked:border-blue-500 peer-checked:bg-blue-50/70 transition-all hover:border-slate-300 flex flex-col items-center justify-center min-h-[96px]">
                            <div class="w-8 h-8 rounded-xl bg-slate-100 peer-checked:bg-blue-500 text-slate-600 peer-checked:text-white flex items-center justify-center mb-1.5 transition-colors">
                                <i data-lucide="users" class="w-4 h-4" aria-hidden="true"></i>
                            </div>
                            <span class="block text-xs font-black text-slate-800 peer-checked:text-blue-700">Kelompok</span>
                            <span class="text-[10px] text-slate-400">Adu Skor Tim Antar-Kelompok</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Hidden Default Sub-Rooms Count (Otomatis Dihitung di Lobi Guru) -->
            <input type="hidden" name="sub_rooms_count" value="1">

            <!-- Info Murid: Tanpa Login (Scan Barcode / PIN) -->
            <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-2xl flex items-start gap-2.5 text-xs text-slate-700">
                <i data-lucide="circle-check" class="w-4 h-4 text-brand-emerald shrink-0 mt-0.5" aria-hidden="true"></i>
                <div class="space-y-1">
                    <p class="leading-relaxed">
                        <strong>Murid Tanpa Login:</strong> Saat sesi dimulai, proyektor menampilkan Barcode QR & PIN 6 digit. Murid cukup memindai dengan kamera atau memasukkan PIN di gawai masing-masing.
                    </p>
                    <p class="text-[11px] text-emerald-800 font-medium">
                        🏟️ <strong>Sub-Arena Otomatis:</strong> Pembagian arena dihitung otomatis di lobi proyektor guru berdasarkan jumlah murid yang masuk agar karakter tidak bertumpuk di layar.
                    </p>
                </div>
            </div>
        </div>

        <!-- Pinned Footer Action (Always Visible at Bottom) -->
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0 rounded-b-3xl">
            <button type="button" class="btnTutupModal btnTutupModalSesi min-h-[46px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer">
                Batal
            </button>
            @if($activeTeacherSession)
                <button type="button" disabled class="min-h-[46px] px-6 py-2.5 rounded-xl bg-slate-200 text-slate-400 text-xs sm:text-sm font-bold cursor-not-allowed inline-flex items-center gap-2">
                    <i data-lucide="lock" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Selesaikan Sesi Sebelumnya</span>
                </button>
            @else
                <button type="submit" id="btnSubmitCreateSession" class="min-h-[46px] px-6 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold shadow-sm transition-transform active:scale-95 inline-flex items-center gap-2 cursor-pointer">
                    <i data-lucide="zap" class="w-4 h-4 text-brand-yellow fill-brand-yellow" aria-hidden="true"></i>
                    <span>Buat PIN & Buka Lobi</span>
                </button>
            @endif
        </div>
    </form>
</div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalSesi = document.getElementById('modalSesi');
        const modalSesiCard = document.getElementById('modalSesiCard');
        const radioKuis = document.getElementById('radioTypeKuis');
        const radioGame = document.getElementById('radioTypeGame');
        const gameSection = document.getElementById('gameDetailsSection');
        const selectGame = document.getElementById('select_game_key');
        const selectTheme = document.getElementById('select_game_theme');
        const radioIndividu = document.getElementById('radioModeIndividu');
        const radioKelompok = document.getElementById('radioModeKelompok');

        const tabBtnIndividu = document.getElementById('tabBtnIndividu');
        const tabBtnKelompok = document.getElementById('tabBtnKelompok');
        const containerGameIndividu = document.getElementById('containerGameIndividu');
        const containerGameKelompok = document.getElementById('containerGameKelompok');
        const badgeActiveCategory = document.getElementById('badgeActiveCategory');
        const gameThemeCardSection = document.getElementById('gameThemeCardSection');
        const themeCardsTamanBermain = document.getElementById('themeCardsTamanBermain');
        const themeCardsLabirin = document.getElementById('themeCardsLabirin');

        const KELOMPOK_KEYS = ['arena', 'kelompok_labirin', 'rebut', 'kata', 'estafet', 'tarik_tambang', 'balap_perahu', 'benteng_kuis'];
        const INDIVIDU_KEYS = ['taman_bermain', 'labirin', 'block_blast', 'rpg_sekolah', 'balap_lari', 'lantai_runtuh', 'tower_jump', 'ular_tangga', 'tebak_angka', 'tebak_gambar'];

        // Fail-safe close modal controller
        function closeModalSesiDirectly() {
            if (!modalSesi) return;
            modalSesi.classList.remove('opacity-100');
            modalSesi.classList.add('opacity-0');
            if (modalSesiCard) {
                modalSesiCard.classList.remove('scale-100');
                modalSesiCard.classList.add('scale-95');
            }
            setTimeout(() => {
                modalSesi.classList.add('hidden');
            }, 250);
        }

        modalSesi?.querySelectorAll('.btnTutupModal, .btnTutupModalSesi, .modalBackdrop').forEach(btn => {
            btn.addEventListener('click', closeModalSesiDirectly);
        });

        // Close on ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalSesi && !modalSesi.classList.contains('hidden')) {
                closeModalSesiDirectly();
            }
        });

        function updateFormatUI() {
            if (radioGame && radioGame.checked) {
                gameSection?.classList.remove('hidden');
            } else {
                gameSection?.classList.add('hidden');
            }
            if (window.lucide) window.lucide.createIcons();
        }

        radioKuis?.addEventListener('change', updateFormatUI);
        radioGame?.addEventListener('change', updateFormatUI);

        // Switch category tab (Individu vs Kelompok)
        function setCategoryTab(category, autoSelectFirst = true) {
            if (category === 'kelompok') {
                tabBtnKelompok?.classList.remove('text-slate-700', 'hover:text-slate-900', 'hover:bg-white/60');
                tabBtnKelompok?.classList.add('bg-blue-600', 'text-white', 'shadow-xs');
                tabBtnKelompok?.setAttribute('aria-selected', 'true');

                tabBtnIndividu?.classList.remove('bg-brand-emerald', 'text-white', 'shadow-xs');
                tabBtnIndividu?.classList.add('text-slate-700', 'hover:text-slate-900', 'hover:bg-white/60');
                tabBtnIndividu?.setAttribute('aria-selected', 'false');

                containerGameKelompok?.classList.remove('hidden');
                containerGameIndividu?.classList.add('hidden');

                if (badgeActiveCategory) {
                    badgeActiveCategory.textContent = 'Mode Kelompok';
                    badgeActiveCategory.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-blue-100 text-blue-800';
                }

                if (radioKelompok) radioKelompok.checked = true;

                if (autoSelectFirst && (!selectGame || !KELOMPOK_KEYS.includes(selectGame.value))) {
                    selectGameCard('arena');
                }
            } else {
                tabBtnIndividu?.classList.remove('text-slate-700', 'hover:text-slate-900', 'hover:bg-white/60');
                tabBtnIndividu?.classList.add('bg-brand-emerald', 'text-white', 'shadow-xs');
                tabBtnIndividu?.setAttribute('aria-selected', 'true');

                tabBtnKelompok?.classList.remove('bg-blue-600', 'text-white', 'shadow-xs');
                tabBtnKelompok?.classList.add('text-slate-700', 'hover:text-slate-900', 'hover:bg-white/60');
                tabBtnKelompok?.setAttribute('aria-selected', 'false');

                containerGameIndividu?.classList.remove('hidden');
                containerGameKelompok?.classList.add('hidden');

                if (badgeActiveCategory) {
                    badgeActiveCategory.textContent = 'Mode Individu';
                    badgeActiveCategory.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-yellow-200/80 text-yellow-900';
                }

                if (radioIndividu) radioIndividu.checked = true;

                if (autoSelectFirst && (!selectGame || !INDIVIDU_KEYS.includes(selectGame.value))) {
                    selectGameCard('taman_bermain');
                }
            }
            if (window.lucide) window.lucide.createIcons();
        }

        tabBtnIndividu?.addEventListener('click', () => setCategoryTab('individu'));
        tabBtnKelompok?.addEventListener('click', () => setCategoryTab('kelompok'));

        // Select a Game Card
        function selectGameCard(gameKey) {
            if (!gameKey) return;
            if (selectGame) selectGame.value = gameKey;

            const isKelompok = KELOMPOK_KEYS.includes(gameKey);

            // Update active state visual on all game cards
            document.querySelectorAll('.game-card-item').forEach(card => {
                const k = card.getAttribute('data-game-key');
                const badge = card.querySelector('.card-check-badge');
                if (k === gameKey) {
                    if (isKelompok) {
                        card.className = 'game-card-item relative p-2 rounded-2xl border-2 border-blue-600 bg-blue-50/60 ring-2 ring-blue-500/20 shadow-xs cursor-pointer transition-all flex flex-col group select-none hover:shadow-md';
                    } else {
                        card.className = 'game-card-item relative p-2 rounded-2xl border-2 border-brand-emerald bg-emerald-50/60 ring-2 ring-brand-emerald/20 shadow-xs cursor-pointer transition-all flex flex-col group select-none hover:shadow-md';
                    }
                    badge?.classList.remove('hidden');
                    badge?.classList.add('flex');
                } else {
                    card.className = 'game-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md';
                    badge?.classList.add('hidden');
                    badge?.classList.remove('flex');
                }
            });

            // Handle theme options display
            if (gameKey === 'taman_bermain') {
                gameThemeCardSection?.classList.remove('hidden');
                themeCardsTamanBermain?.classList.remove('hidden');
                themeCardsLabirin?.classList.add('hidden');
                const curTheme = selectTheme ? selectTheme.value : '';
                if (!['taman_sekolah', 'taman_pantai'].includes(curTheme)) {
                    selectThemeCard('taman_sekolah');
                } else {
                    selectThemeCard(curTheme);
                }
            } else if (gameKey === 'labirin') {
                gameThemeCardSection?.classList.remove('hidden');
                themeCardsLabirin?.classList.remove('hidden');
                themeCardsTamanBermain?.classList.add('hidden');
                const curTheme = selectTheme ? selectTheme.value : '';
                if (!['taman', 'kastil', 'es', 'gua'].includes(curTheme)) {
                    selectThemeCard('taman');
                } else {
                    selectThemeCard(curTheme);
                }
            } else {
                gameThemeCardSection?.classList.add('hidden');
                themeCardsTamanBermain?.classList.add('hidden');
                themeCardsLabirin?.classList.add('hidden');
            }

            if (window.lucide) window.lucide.createIcons();
        }

        // Select a Theme Card
        function selectThemeCard(themeKey) {
            if (!themeKey) return;
            if (selectTheme) selectTheme.value = themeKey;

            document.querySelectorAll('.theme-card-item').forEach(card => {
                const tk = card.getAttribute('data-theme-key');
                const badge = card.querySelector('.theme-check-badge');
                if (tk === themeKey) {
                    card.className = 'theme-card-item relative p-2 rounded-2xl border-2 border-brand-emerald bg-emerald-50/60 ring-2 ring-brand-emerald/20 shadow-xs cursor-pointer transition-all flex flex-col group select-none hover:shadow-md';
                    badge?.classList.remove('hidden');
                    badge?.classList.add('flex');
                } else {
                    card.className = 'theme-card-item relative p-2 rounded-2xl border-2 border-slate-200 cursor-pointer transition-all bg-white flex flex-col group select-none hover:border-slate-300 hover:shadow-md';
                    badge?.classList.add('hidden');
                    badge?.classList.remove('flex');
                }
            });

            if (window.lucide) window.lucide.createIcons();
        }

        // Attach click listener to each game card
        document.querySelectorAll('.game-card-item').forEach(card => {
            card.addEventListener('click', () => {
                const key = card.getAttribute('data-game-key');
                const mode = card.getAttribute('data-mode');
                selectGameCard(key);
                if (mode === 'pvp_kelompok') {
                    if (radioKelompok) radioKelompok.checked = true;
                } else {
                    if (radioIndividu) radioIndividu.checked = true;
                }
            });
        });

        // Attach click listener to each theme card
        document.querySelectorAll('.theme-card-item').forEach(card => {
            card.addEventListener('click', () => {
                const key = card.getAttribute('data-theme-key');
                selectThemeCard(key);
            });
        });

        // Listen for programmatic updates on select_game_key (e.g. from games/index.blade.php)
        selectGame?.addEventListener('change', () => {
            const val = selectGame.value;
            if (KELOMPOK_KEYS.includes(val)) {
                setCategoryTab('kelompok', false);
            } else {
                setCategoryTab('individu', false);
            }
            selectGameCard(val);
            if (selectTheme && selectTheme.value) {
                selectThemeCard(selectTheme.value);
            }
        });

        // Listen for programmatic updates on select_game_theme
        selectTheme?.addEventListener('change', () => {
            selectThemeCard(selectTheme.value);
        });

        // Step 4 Mode Radio change listener: bidirectional sync
        radioKelompok?.addEventListener('change', () => {
            if (radioKelompok.checked && radioGame && radioGame.checked) {
                setCategoryTab('kelompok');
            }
        });

        radioIndividu?.addEventListener('change', () => {
            if (radioIndividu.checked && radioGame && radioGame.checked) {
                setCategoryTab('individu');
            }
        });

        // Initialize default selection
        const initialGameKey = selectGame?.value || 'taman_bermain';
        if (KELOMPOK_KEYS.includes(initialGameKey)) {
            setCategoryTab('kelompok', false);
        } else {
            setCategoryTab('individu', false);
        }
        selectGameCard(initialGameKey);

        updateFormatUI();

        // 3. Handler Dropdown Kelas & Input Kelas Kustom
        const selectClass = document.getElementById('modal_class_name');
        const customClassWrapper = document.getElementById('wrapperCustomClassName');
        const customClassInput = document.getElementById('inputCustomClassName');
        const formSession = document.getElementById('formCreateSession');

        selectClass?.addEventListener('change', () => {
            if (selectClass.value === 'custom') {
                customClassWrapper?.classList.remove('hidden');
                customClassInput?.focus();
            } else {
                customClassWrapper?.classList.add('hidden');
            }
        });

        formSession?.addEventListener('submit', (e) => {
            if (selectClass && selectClass.value === 'custom') {
                const customVal = customClassInput ? customClassInput.value.trim() : '';
                if (!customVal) {
                    e.preventDefault();
                    alert('Silakan ketik nama kelas Anda terlebih dahulu.');
                    customClassInput?.focus();
                    return;
                }
                // Update value option terpilih agar terkirim ke server
                const activeOption = selectClass.options[selectClass.selectedIndex];
                if (activeOption) {
                    activeOption.value = customVal;
                }
            }
        });

        // Setup animasi rotasi dropdown chevron untuk semua custom select di modal
        document.querySelectorAll('.custom-select-wrapper select').forEach(selectEl => {
            const wrapper = selectEl.closest('.custom-select-wrapper');
            const chevron = wrapper?.querySelector('.select-chevron');

            function rotateUp() {
                wrapper?.classList.add('is-open');
                chevron?.classList.add('is-rotated');
            }
            function rotateDown() {
                wrapper?.classList.remove('is-open');
                chevron?.classList.remove('is-rotated');
            }

            selectEl.addEventListener('focus', rotateUp);
            selectEl.addEventListener('blur', rotateDown);
            selectEl.addEventListener('change', () => {
                rotateUp();
                setTimeout(rotateDown, 180);
            });
            selectEl.addEventListener('click', () => {
                if (!wrapper?.classList.contains('is-open')) {
                    rotateUp();
                }
            });
        });
    });
</script>
