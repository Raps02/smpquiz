@extends('layouts.dashboard')

@section('title', 'Pilihan Kuis & Game Edukasi')
@section('page_title', 'Pilihan Kuis & Game Edukasi')
@section('page_subtitle', 'Koleksi format kuis layar bersama (Kahoot-style) dan game metaverse 2D untuk kelas SMP Islam Parung')

@section('content')
<div class="max-w-7xl mx-auto space-y-7 pb-10">

    <!-- 1. Hero Announcement Banner: Penjelasan Format Kuis vs Format Game -->
    <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-950 text-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-800 relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-80 h-80 bg-brand-emerald/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -left-10 -top-10 w-60 h-60 bg-brand-yellow/15 rounded-full blur-3xl pointer-events-none"></div>

        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 relative z-10">
            <div class="space-y-3 max-w-3xl">
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight leading-snug">
                    Pilih Format Evaluasi: Kuis atau Game
                </h1>
                
                <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
                    <strong>Format Kuis</strong> menjalankan evaluasi layar proyektor (model Kahoot) dengan tombol respon cepat di HP murid dan penjelasan privat AI. Sedangkan <strong>Format Game</strong> mengajak murid mengendalikan karakter avatar di dunia 2D (Taman, Labirin, dan 5 Game Metaverse Kelompok).
                </p>
            </div>
        </div>
    </div>

    <!-- 2. Action Filter Bar & Search -->
    <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/90 shadow-sm">
        <!-- Filter Kategori Game & Kuis (Vanilla JS Filter) -->
        <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-2xl overflow-x-auto" id="filterButtonGroup">
            <button type="button" class="tab-format-filter px-4 py-2 rounded-xl text-xs font-bold transition-all bg-white text-slate-900 shadow-xs whitespace-nowrap" data-filter="all">
                Semua
            </button>
            <button type="button" class="tab-format-filter px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap" data-filter="kuis">
                Kuis
            </button>
            <button type="button" class="tab-format-filter px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap" data-filter="game_individu">
                Game
            </button>
            <button type="button" class="tab-format-filter px-4 py-2 rounded-xl text-xs font-bold transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap" data-filter="game_kelompok">
                Kelompok
            </button>
        </div>

        <!-- Search Input Backend Form -->
        <form action="{{ route('games.index') }}" method="GET" class="relative md:w-72" id="searchFormatForm">
            @if(request('category') && request('category') !== 'all')
                <input type="hidden" name="category" value="{{ request('category') }}" id="searchCategoryInput">
            @endif
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
            <input 
                type="text" 
                name="search"
                id="searchFormatInput"
                value="{{ request('search') }}"
                placeholder="Cari kuis atau game..." 
                class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs sm:text-sm font-semibold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all min-h-[44px]"
            >
            @if(request('search'))
                <a href="{{ route('games.index', array_filter(['category' => request('category')])) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5" title="Hapus pencarian">
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- 3. Grid Card Pilihan Kuis & Game -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" id="formatGrid">
        
        <!-- CARD 1: Format Kuis Proyektor (Individu) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="kuis" data-mode="individu" data-format="kuis" data-key="kuis" data-title="Kuis Layar Bersama (Individu)">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-brand-emerald text-xs font-bold border border-emerald-200">
                        Format Kuis &bull; Layar Bersama
                    </span>
                    <span class="text-xs font-bold text-slate-400">Pentas Top 5 On Stage</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-brand-emerald transition-colors">
                    Kuis Layar Bersama (Individu)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Model pentas panggung sekolah outdoor: Soal dan podium Top 5 On Stage tampil di proyektor kelas lengkap dengan Hall of Fame penonton, siswa menjawab via gawai HP masing-masing.
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_kuis_individu.png') }}" 
                        alt="Preview Kuis Layar Bersama (Individu)" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Proyektor + Tombol HP
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/30 backdrop-blur-md text-emerald-300 font-mono text-[10px] font-bold border border-emerald-400/20 shadow-xs">
                            Top 5 On Stage
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Panggung Top 5 Lapangan</span>
                        <span class="text-emerald-300 font-bold">Hall of Fame</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400">Semua Mata Pelajaran</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', ['game' => 'kuis', 'mode' => 'individu']) }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Kuis Layar Bersama (Individu)" data-format="kuis" data-key="kuis" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 2: Format Kuis Proyektor (Kelompok Tim) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="kuis" data-mode="pvp_kelompok" data-format="kuis" data-key="kuis" data-title="Kuis Turnamen Tim (Kelompok)">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                        Format Kuis &bull; Turnamen Tim
                    </span>
                    <span class="text-xs font-bold text-slate-400">4 Meja Regu Teater</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-blue-700 transition-colors">
                    Kuis Turnamen Tim (Kelompok)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Panggung auditorium teater cerdas cermat 4 regu meja kontestan (Garuda, Rajawali, Cendrawasih, Komodo) dengan bel buzzer dan reaksi emosi tim di layar proyektor.
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_kuis_kelompok.png') }}" 
                        alt="Preview Kuis Turnamen Tim (Kelompok)" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                            4 Meja Bel Buzzer
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/30 backdrop-blur-md text-blue-300 font-mono text-[10px] font-bold border border-blue-400/20 shadow-xs">
                            Auditorium Teater
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Panggung Cerdas Cermat</span>
                        <span class="text-blue-300 font-bold">Lampu & Reaksi Tim</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400">Semua Mata Pelajaran</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', ['game' => 'kuis', 'mode' => 'kelompok']) }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Kuis Turnamen Tim (Kelompok)" data-format="kuis" data-key="kuis" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 3: Taman Bermain Kuis 2D (Individu) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="taman_bermain" data-title="Taman Bermain Kuis 2D">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200">
                        Game Individu &bull; Avatar 2D
                    </span>
                    <span class="text-xs font-bold text-slate-400">3 Tema Peta</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-brand-emerald transition-colors">
                    Taman Bermain Kuis 2D
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Eksplorasi peta 2D bergaya ZEP: Murid menggerakkan avatar, berinteraksi dengan pos-pos kuis interaktif di taman untuk mengumpulkan bintang.
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-taman-kuis/tema_sekolah/preview_contoh_scene.png') }}" 
                        alt="Taman Bermain Kuis 2D Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            2D Canvas Engine &bull; Touch HP
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/30 backdrop-blur-md text-emerald-300 font-mono text-[10px] font-bold border border-emerald-400/20 shadow-xs">
                            Metaverse 2D
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Tema: Sekolah &bull; Pantai &bull; Taman</span>
                        <span class="text-emerald-300 font-bold">Sound FX Web Audio</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-700">3 Tema Tersedia</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'taman-bermain') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Taman Bermain Kuis 2D" data-format="game" data-key="taman_bermain" data-mode="individu" data-theme="taman_sekolah">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 4: Labirin Kuis 2D (Individu) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="labirin" data-title="Labirin Kuis 2D">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-purple-50 text-purple-700 text-xs font-bold border border-purple-200">
                        Game Individu &bull; Fog of War
                    </span>
                    <span class="text-xs font-bold text-slate-400">4 Tema Peta</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-purple-700 transition-colors">
                    Labirin Kuis 2D
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Jelajah labirin misterius berkabut: Murid membuka gerbang berantai dan peti harta karun dengan menjawab kuis untuk mencapai pintu keluar.
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-labirin-kuis/tema/preview_taman.png') }}" 
                        alt="Labirin Kuis 2D Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-purple-400 animate-pulse"></span>
                            Fog of War &bull; Mini Map
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-purple-500/30 backdrop-blur-md text-purple-300 font-mono text-[10px] font-bold border border-purple-400/20 shadow-xs">
                            Maze Crawler
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Tema: Taman &bull; Kastil &bull; Es &bull; Gua</span>
                        <span class="text-purple-300 font-bold">Item Booster Kuis</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-purple-700">4 Tema Peta</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'labirin') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Labirin Kuis 2D" data-format="game" data-key="labirin" data-mode="individu" data-theme="taman">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD: Block Blast: Puzzle Kuis (Individu) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="block_blast" data-title="Block Blast">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold border border-amber-200">
                        Game Individu &bull; Puzzle Balok 3D
                    </span>
                    <span class="text-xs font-bold text-slate-400">10x Blast Pop-up Kuis</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-amber-600 transition-colors">
                    Block Blast
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Game susun balok taktil 3D skeuomorphic yang adiktif! Susun balok di papan 8x8 dan pecahkan baris/kolom. Setiap 10x memecahkan balok, muncul pop-up kuis dari Guru!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/block_blast.png') }}" 
                        alt="Block Blast Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Pop-up Tiap 10x Blast
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-amber-500/30 backdrop-blur-md text-amber-300 font-mono text-[10px] font-bold border border-amber-400/20 shadow-xs">
                            Tactile 3D
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Papan 8x8 & Revival Quiz</span>
                        <span class="text-amber-300 font-bold">Sinkron Poin ke Guru</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-700">Tantangan Kuis 10x Blast</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'block_blast') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Block Blast" data-format="game" data-key="block_blast" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD: Petualangan Sekolah 2D (School Quest RPG) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="rpg_sekolah" data-title="Petualangan Sekolah 2D">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200">
                        Game Individu &bull; RPG 2D Sekolah
                    </span>
                    <span class="text-xs font-bold text-slate-400">6 Pos Kuis Ruangan</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-emerald-700 transition-colors">
                    Petualangan Sekolah 2D
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Jelajahi peta sekolah 2D (Halaman, Ruang BK, UKS, Koridor, Lab, dan Ruang Pimpinan). Dekati NPC dan easel interaktif di tiap ruangan untuk memecahkan soal kuis SMP!
                </p>

                <!-- Visual Box: Real Map Preview -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('assets/school_rpg/school_map.png') }}" 
                        alt="Petualangan Sekolah 2D Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Chibi 32x32 Walk Cycle
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/30 backdrop-blur-md text-emerald-300 font-mono text-[10px] font-bold border border-emerald-400/20 shadow-xs">
                            Top-Down RPG
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Eksplorasi Pos & Easel Kuis</span>
                        <span class="text-emerald-300 font-bold">Sinkron Skor Kelas</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-700">6 Pos Ruangan Interaktif</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'rpg_sekolah') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Petualangan Sekolah 2D" data-format="game" data-key="rpg_sekolah" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 5: Arena Zona Kelompok (Kelompok 1/5) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="arena" data-title="Arena Zona Kelompok">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                        Game Kelompok &bull; Arena Zona
                    </span>
                    <span class="text-xs font-bold text-slate-400">Tim 4-6 Orang</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-blue-700 transition-colors">
                    Arena Zona Kelompok
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Soal tampil di papan arena. Semua anggota tim harus lari ke zona A, B, C, atau D. Skor dihitung dari % anggota yang benar + bonus +100 bila 100% kompak!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_arena.png') }}" 
                        alt="Arena Zona Kelompok Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                            Multiplayer &bull; Bot Supported
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/30 backdrop-blur-md text-blue-300 font-mono text-[10px] font-bold border border-blue-400/20 shadow-xs">
                            Zone Rush
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>4 Zona Jawaban (A, B, C, D)</span>
                        <span class="text-blue-300 font-bold">Bonus Kompak 100%</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-700">Mekanik Kekompakan</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'arena') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Arena Zona Kelompok" data-format="game" data-key="arena" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 6: Labirin Kelompok (Kelompok 2/5) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="kelompok_labirin" data-title="Labirin Kelompok">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                        Game Kelompok &bull; Kolaborasi Labirin
                    </span>
                    <span class="text-xs font-bold text-slate-400">Tim 4-6 Orang</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-blue-700 transition-colors">
                    Labirin Kelompok
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Balapan keluar labirin kelompok: Gerbang hanya terbuka jika 2 tombol diinjak bersamaan, dan tiap murid hanya melihat 2 dari 4 opsi jawaban kuis!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_labirin.png') }}" 
                        alt="Labirin Kelompok Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                            Injak Tombol Barengan
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/30 backdrop-blur-md text-blue-300 font-mono text-[10px] font-bold border border-blue-400/20 shadow-xs">
                            Co-op Maze
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Pilihan Terbagi Antara Murid</span>
                        <span class="text-blue-300 font-bold">Finish Bersama Tim</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-700">Mekanik Berbagi Opsi</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'labirin-kelompok') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Labirin Kelompok" data-format="game" data-key="kelompok_labirin" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 7: Rebut Wilayah (Kelompok 3/5) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="rebut" data-title="Rebut Wilayah">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                         Game Kelompok &bull; Kontrol Area
                    </span>
                    <span class="text-xs font-bold text-slate-400">Durasi 5 Menit</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-blue-700 transition-colors">
                    Rebut Wilayah
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Kuasai pos untuk poin tiap detik: Butuh minimal 3 anggota di lingkaran pos untuk merebut, lalu jawab soal kuis bersama tim dan jaga pos dari musuh!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_rebut.png') }}" 
                        alt="Rebut Wilayah Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                            Bagi Tugas Serang & Jaga
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/30 backdrop-blur-md text-blue-300 font-mono text-[10px] font-bold border border-blue-400/20 shadow-xs">
                            Territory War
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Poin Akumulasi Tiap Detik</span>
                        <span class="text-blue-300 font-bold">Pos Yang Dijaga Aman</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-700">Strategi & Pembagian Peran</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'rebut') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Rebut Wilayah" data-format="game" data-key="rebut" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 8: Kepingan Kata (Kelompok 4/5) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="kata" data-title="Kepingan Kata">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                         Game Kelompok &bull; Susun Kata
                    </span>
                    <span class="text-xs font-bold text-slate-400">3 Ronde</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-blue-700 transition-colors">
                    Kepingan Kata
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Jawab kuis di peti untuk dapat balok huruf, bawa 1 huruf per siswa ke papan markas, lalu susun kata rahasia bersama tim berdasarkan petunjuk!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_kata.png') }}" 
                        alt="Kepingan Kata Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                            Bawa Huruf & Susun Kata
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/30 backdrop-blur-md text-blue-300 font-mono text-[10px] font-bold border border-blue-400/20 shadow-xs">
                            Word Scramble
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>1 Murid Bawa 1 Balok Huruf</span>
                        <span class="text-blue-300 font-bold">Papan Markas Tim</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-700">Teka-Teki Edukatif</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'kata') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Kepingan Kata" data-format="game" data-key="kata" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 9: Estafet Kuis (Kelompok 5/5) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="estafet" data-title="Estafet Kuis">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                         Game Kelompok &bull; Lari Estafet
                    </span>
                    <span class="text-xs font-bold text-slate-400">Semua Anggota Lari</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-blue-700 transition-colors">
                    Estafet Kuis
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Lintasan per kelompok dengan 2 gerbang soal per segmen. Setiap anggota pasti lari satu segmen, dan anggota yang menunggu bisa mengirim bantuan 50:50!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_estafet.png') }}" 
                        alt="Estafet Kuis Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                            Bantuan 50:50 Antar-Kawan
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/30 backdrop-blur-md text-blue-300 font-mono text-[10px] font-bold border border-blue-400/20 shadow-xs">
                            Relay Sprint
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Oper Tongkat Estafet</span>
                        <span class="text-blue-300 font-bold">Gerbang Pilihan Ganda</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-700">Dukungan Saling Bantu</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'estafet') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Estafet Kuis" data-format="game" data-key="estafet" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 10: Battle Tarik Tambang (Kelompok 6/6) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="tarik_tambang" data-title="Battle Tarik Tambang">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold border border-red-200">
                         Game Kelompok &bull; Tarik Tambang
                    </span>
                    <span class="text-xs font-bold text-slate-400">Tim Merah vs Biru</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-red-700 transition-colors">
                    Battle Tarik Tambang (Tug of War)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Adu kekuatan tarik tambang 2 kelompok secara real-time! Jawab soal kuis dengan cepat & tepat, manfaatkan burst stamina dan virtual analog untuk menarik pita melewati garis batas kemenangan!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('asset-kelompok-games/preview_tarik_tambang.png') }}" 
                        alt="Battle Tarik Tambang Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='{{ asset('images/games/tarik_tambang.png') }}';"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-black/35 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-400 animate-pulse"></span>
                            Reverb WebSocket Live Sync
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-red-500/30 backdrop-blur-md text-red-300 font-mono text-[10px] font-bold border border-red-400/20 shadow-xs">
                            Tug of War
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Chibi Physics 2D &bull; 17 Agustus</span>
                        <span class="text-red-300 font-bold">Stamina & Streak</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-red-700">Pertempuran Sengit 2 Tim</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'tarik_tambang') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Battle Tarik Tambang" data-format="game" data-key="tarik_tambang" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 11: Balap Perahu Beregu (Regatta Dragon Boat) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="balap_perahu" data-title="Balap Perahu Beregu">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold border border-blue-200">
                         Game Kelompok &bull; Regatta Perahu
                    </span>
                    <span class="text-xs font-bold text-slate-400">4 Tim Perahu Naga</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-blue-700 transition-colors">
                    Balap Perahu Beregu (Dragon Boat Regatta)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Lomba dayung perahu naga 4 kelompok menuju garis finish 1.000 meter! Jawab soal kuis untuk memicu semburan api naga (+85m), ketuk ritme dayung bersama regu, dan raih podium juara!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/balap_perahu.png') }}" 
                        alt="Balap Perahu Beregu Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                            Reverb WebSocket Live Sync
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-blue-500/30 backdrop-blur-md text-blue-300 font-mono text-[10px] font-bold border border-blue-400/20 shadow-xs">
                            4 Lanes
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Canvas 2D &bull; Audio Synth</span>
                        <span class="text-amber-300 font-bold">Turbo Naga & Ritme Dayung</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-blue-700">Kompetisi 4 Jalur Perahu</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'balap_perahu') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Balap Perahu Beregu" data-format="game" data-key="balap_perahu" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 12: Balap Lari 2D (Speed Runner) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="balap_lari" data-title="Balap Lari 2D">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold border border-amber-200">
                        ⚡ Game Individu &bull; Atletik Tartan Track
                    </span>
                    <span class="text-xs font-bold text-slate-400">10 Gate Rintangan</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-amber-600 transition-colors">
                    Balap Lari Rintangan 2D (Speed Runner)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Balapan lari sprint di lintasan tartan sekolah! Lompat rintangan, taklukkan 10 gerbang kuis SMP, pacu nitro sprint saat jawaban benar (+100 XP), dan lolos tanpa nilai tanpa stuck!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/balap_lari.png') }}" 
                        alt="Balap Lari 2D Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                            Canvas 2D Physics
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-amber-500/30 backdrop-blur-md text-amber-300 font-mono text-[10px] font-bold border border-amber-400/20 shadow-xs">
                            10 Gates
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Space / Tap to Jump</span>
                        <span class="text-amber-300 font-bold">100 XP per Gate</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-700">Sprint & Rintangan Sekolah</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'balap_lari') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Balap Lari 2D" data-format="game" data-key="balap_lari" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 13: Lantai Runtuh (Quiz Royale) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="lantai_runtuh" data-title="Lantai Runtuh Royale">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-bold border border-indigo-200">
                        💥 Game Individu &bull; Quiz Royale
                    </span>
                    <span class="text-xs font-bold text-slate-400">4 Kuadran A/B/C/D</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-indigo-600 transition-colors">
                    Lantai Runtuh (Quiz Royale Arena)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Survival kuis di arena 4 kuadran dinamis! Waktu 15 detik untuk bergerak ke zona ubin yang benar sebelum lantai yang salah runtuh ke jurang!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/lantai_runtuh.png') }}" 
                        alt="Lantai Runtuh Royale Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-400 animate-pulse"></span>
                            Keyboard & D-Pad Touch
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-indigo-500/30 backdrop-blur-md text-indigo-300 font-mono text-[10px] font-bold border border-indigo-400/20 shadow-xs">
                            10 Ronde
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>W/A/S/D atau Panah</span>
                        <span class="text-amber-300 font-bold">100 Pts per Safe Tile</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-indigo-700">Refleks Gerak & Kuis Cepat</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'lantai_runtuh') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Lantai Runtuh Royale" data-format="game" data-key="lantai_runtuh" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 14: Lompat Cerdas (Tower Jump) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="tower_jump" data-title="Lompat Cerdas Tower">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 text-teal-700 text-xs font-bold border border-teal-200">
                        🚀 Game Individu &bull; Tower Platformer
                    </span>
                    <span class="text-xs font-bold text-slate-400">10 Buku Emas</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-teal-600 transition-colors">
                    Lompat Cerdas (Tower Platform Jump)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Panjat menara sekolah dengan melompat antar platform! Ambil 10 buku kuis emas, luncurkan pegas roket saat menjawab benar (+100 XP), dan raih puncak menara tertinggi!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/tower_jump.png') }}" 
                        alt="Lompat Cerdas Tower Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-teal-400 animate-pulse"></span>
                            Continuous Platform Jumper
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-teal-500/30 backdrop-blur-md text-teal-300 font-mono text-[10px] font-bold border border-teal-400/20 shadow-xs">
                            Tower Height
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>A / D / Touch Sides</span>
                        <span class="text-amber-300 font-bold">Rocket Launch +100 XP</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-teal-700">Platformer Edukasi Menara</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'tower_jump') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Lompat Cerdas Tower" data-format="game" data-key="tower_jump" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 15: Benteng Kuis (Capture The Flag Kelompok) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_kelompok" data-mode="pvp_kelompok" data-format="game" data-key="benteng_kuis" data-title="Benteng Kuis Kelompok">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-rose-50 text-rose-700 text-xs font-bold border border-rose-200">
                        🛡️ Game Kelompok &bull; Capture The Flag
                    </span>
                    <span class="text-xs font-bold text-slate-400">10 Pos Benteng</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-rose-600 transition-colors">
                    Benteng Kuis Kelompok (Capture The Flag)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Pertempuran perebutan markas antara Benteng Merah vs Biru! Sistem giliran tongkat estafet perwakilan regu per soal, rekan setim mode penonton bersorak live!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/benteng_kuis.png') }}" 
                        alt="Benteng Kuis Kelompok Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-400 animate-pulse"></span>
                            Estafet Perwakilan Regu
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-rose-500/30 backdrop-blur-md text-rose-300 font-mono text-[10px] font-bold border border-rose-400/20 shadow-xs">
                            10 Pos
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Sorak: 🛡️ ⚔️ 🔥 ⚡</span>
                        <span class="text-amber-300 font-bold">Lolosin Tanpa Nilai</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-rose-700">Taktik Regu & Rebut Markas</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'benteng_kuis') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Benteng Kuis Kelompok" data-format="game" data-key="benteng_kuis" data-mode="pvp_kelompok">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 16: Ular Tangga Kuis (Snakes & Ladders Edukasi) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="ular_tangga" data-title="Ular Tangga Kuis">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200">
                        🐍 Game Edukasi &bull; Papan 100 Ular Tangga
                    </span>
                    <span class="text-xs font-bold text-slate-400">Tangga, Task & Finish</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-emerald-600 transition-colors">
                    Ular Tangga Kuis (Edukasi 100 Kotak)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Lemparkan dadu dan jelajahi papan 100 kotak! Kuis muncul saat menaiki tangga dan menginjak kotak task. Semua soal yang terlewati wajib diselesaikan di gerbang finish!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/ular_tangga.png') }}" 
                        alt="Ular Tangga Kuis Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Canvas Board 10x10
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/30 backdrop-blur-md text-emerald-300 font-mono text-[10px] font-bold border border-emerald-400/20 shadow-xs">
                            100 Kotak
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Dadu 1-6 & Pion Bergerak</span>
                        <span class="text-amber-300 font-bold">100 XP per Soal</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-700">Board Game Klasik Edukasi</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'ular_tangga') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Ular Tangga Kuis" data-format="game" data-key="ular_tangga" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 17: Tebak Angka 3D (Mystery Number & Kuis WebGL) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="tebak_angka" data-title="Tebak Angka 3D">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold border border-amber-200">
                        🎲 Game Individu &bull; Duel 1 vs 1 3D
                    </span>
                    <span class="text-xs font-bold text-slate-400">Papan 1-100 & Kuis Bonus</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-amber-600 transition-colors">
                    Tebak Angka 3D (Tebak Angka 1-100 & Kuis Kelas 3D WebGL)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Duel seru 1 vs 1 menebak angka rahasia lawan 1-100 dengan visual ruang kelas 3D WebGL. Jawab kuis tiap 20 detik untuk mencoret 5 angka salah dan raih poin kemenangan!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/tebak_angka.png') }}" 
                        alt="Tebak Angka 3D Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                            Kelas 3D WebGL
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-amber-500/30 backdrop-blur-md text-amber-300 font-mono text-[10px] font-bold border border-amber-400/20 shadow-xs">
                            Duel 1v1 / Bot
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Papan Eliminasi 1-100</span>
                        <span class="text-emerald-300 font-bold">+10 Poin & Eliminasi 5</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-700">Duel Angka Rahasia & Kuis</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'tebak_angka') }}" class="min-h-[36px] px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-amber-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Tebak Angka 3D" data-format="game" data-key="tebak_angka" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- CARD 18: Tebak Gambar RPG (Dunia 2D Multi-Area & Kotak Misteri) -->
        <div class="format-card bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 hover:shadow-md hover:border-brand-emerald/40 transition-all flex flex-col justify-between group" data-category="game_individu" data-mode="individu" data-format="game" data-key="tebak_gambar" data-title="Tebak Gambar RPG">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200">
                        🗺️ Game Individu &bull; Petualangan RPG 2D
                    </span>
                    <span class="text-xs font-bold text-slate-400">Dunia Multi-Area & 8 NPC</span>
                </div>

                <h3 class="text-lg font-extrabold text-slate-900 leading-snug group-hover:text-emerald-600 transition-colors">
                    Tebak Gambar RPG (Dunia 2D Multi-Area & Kotak Misteri)
                </h3>

                <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    Jelajahi dunia 2D (desa, hutan, pantai, toko, rumah guru), temukan NPC misterius, dan tebak gambar yang terbuka kotak demi kotak lebih cepat dari lawan untuk meraih poin tertinggi!
                </p>

                <!-- Visual Box: Real Game Screenshot -->
                <div class="h-40 rounded-2xl relative overflow-hidden border border-slate-200/80 bg-slate-900 group/img shadow-inner">
                    <img 
                        src="{{ asset('images/games/tebak_gambar.png') }}" 
                        alt="Tebak Gambar RPG Gameplay Preview" 
                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-black/40 pointer-events-none"></div>

                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between text-[11px] pointer-events-none">
                        <span class="flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-black/60 backdrop-blur-md text-white font-bold text-[10px] border border-white/10 shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Dunia 2D Multi-Area
                        </span>
                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/30 backdrop-blur-md text-emerald-300 font-mono text-[10px] font-bold border border-emerald-400/20 shadow-xs">
                            Duel 1v1 / Bot
                        </span>
                    </div>

                    <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between text-[10px] text-slate-200 font-semibold pointer-events-none drop-shadow">
                        <span>Grid 8x5 Tile Reveal</span>
                        <span class="text-emerald-300 font-bold">Max 100 Poin per NPC</span>
                    </div>
                </div>
            </div>

            <div class="pt-5 mt-5 border-t border-slate-100 flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-700">Petualangan & Tebak Cepat</span>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('game.preview', 'tebak_gambar') }}" class="min-h-[36px] px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-900 border border-emerald-200/60 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1 active:scale-95">
                        <i data-lucide="circle-play" class="w-3.5 h-3.5 text-emerald-700" aria-hidden="true"></i>
                        <span>Coba Demo</span>
                    </a>
                    <button type="button" class="btnLaunchSession min-h-[36px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1" data-title="Tebak Gambar RPG" data-format="game" data-key="tebak_gambar" data-mode="individu">
                        <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Buat Sesi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Empty State jika format/game tidak ditemukan -->
        <div id="noGameMatchCard" class="hidden col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200/90 p-8 space-y-3">
            <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center mx-auto">
                <i data-lucide="search-x" class="w-8 h-8"></i>
            </div>
            <h4 class="font-bold text-slate-800 text-base">Game atau Format Kuis Tidak Ditemukan</h4>
            <p class="text-xs text-slate-500 max-w-sm mx-auto">
                Tidak ada format yang cocok dengan kata kunci pencarian Anda. Coba gunakan kata kunci seperti "kahoot", "labirin", "block blast", atau "estafet".
            </p>
            <div class="pt-2">
                <a href="{{ route('games.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Tampilkan Semua Game</span>
                </a>
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Filter Kategori Format Kuis & Game
        const filterButtons = document.querySelectorAll('.tab-format-filter');
        const formatCards = document.querySelectorAll('.format-card');
        const searchInput = document.getElementById('searchFormatInput');
        const noGameMatchCard = document.getElementById('noGameMatchCard');
        let currentFilter = '{{ request("category", "all") }}';

        function filterItems() {
            const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
            let visibleCount = 0;

            formatCards.forEach(card => {
                const cardCat = card.getAttribute('data-category');
                const cardTitle = card.querySelector('h3').textContent.toLowerCase();
                const cardDesc = card.querySelector('p').textContent.toLowerCase();

                let matchesFilter = false;
                if (currentFilter === 'all') {
                    matchesFilter = true;
                } else if (currentFilter === 'kuis') {
                    matchesFilter = cardCat === 'kuis';
                } else if (currentFilter === 'game_individu') {
                    matchesFilter = cardCat === 'game_individu';
                } else if (currentFilter === 'game_kelompok') {
                    matchesFilter = cardCat === 'game_kelompok';
                }

                const matchesQuery = !query || cardTitle.includes(query) || cardDesc.includes(query);

                if (matchesFilter && matchesQuery) {
                    card.style.display = 'flex';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (noGameMatchCard) {
                noGameMatchCard.classList.toggle('hidden', visibleCount > 0);
            }
        }

        filterItems();

        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => {
                    b.classList.remove('bg-white', 'text-slate-900', 'shadow-xs');
                    b.classList.add('text-slate-600');
                });
                btn.classList.add('bg-white', 'text-slate-900', 'shadow-xs');
                btn.classList.remove('text-slate-600');
                currentFilter = btn.getAttribute('data-filter');
                filterItems();
            });
        });

        searchInput?.addEventListener('input', filterItems);

        // 2. Tombol Launch Session dari Card
        document.querySelectorAll('.btnLaunchSession').forEach(btn => {
            btn.addEventListener('click', () => {
                const gameTitle = btn.getAttribute('data-title');
                const sessionFormat = btn.getAttribute('data-format') || 'kuis';
                const gameKey = btn.getAttribute('data-key') || '';
                const gameMode = btn.getAttribute('data-mode') || 'individu';
                const gameTheme = btn.getAttribute('data-theme') || '';

                openCreateSessionModalWithParams(gameTitle, sessionFormat, gameKey, gameMode, gameTheme);
            });
        });

        function openCreateSessionModalWithParams(title, format, key, mode, theme) {
            const modalSesi = document.getElementById('modalSesi');
            const modalContent = document.getElementById('modalSesiCard');

            if (!modalSesi) return;

            // Set Format Radio
            const radioKuis = document.getElementById('radioTypeKuis');
            const radioGame = document.getElementById('radioTypeGame');
            if (format === 'game') {
                if (radioGame) radioGame.checked = true;
            } else {
                if (radioKuis) radioKuis.checked = true;
            }
            radioKuis?.dispatchEvent(new Event('change'));
            radioGame?.dispatchEvent(new Event('change'));

            // Set Game Select
            const selectGame = document.getElementById('select_game_key');
            if (selectGame && key) {
                selectGame.value = key;
                selectGame.dispatchEvent(new Event('change'));
            }

            // Set Theme Select
            const selectTheme = document.getElementById('select_game_theme');
            if (selectTheme && theme) {
                selectTheme.value = theme;
            }

            // Set Mode Radio
            const radioIndividu = document.getElementById('radioModeIndividu');
            const radioKelompok = document.getElementById('radioModeKelompok');
            if (mode === 'pvp_kelompok') {
                if (radioKelompok) radioKelompok.checked = true;
            } else {
                if (radioIndividu) radioIndividu.checked = true;
            }

            // Buka Modal
            modalSesi.classList.remove('hidden');
            requestAnimationFrame(() => {
                modalSesi.classList.remove('opacity-0');
                modalSesi.classList.add('opacity-100');
                if (modalContent) {
                    modalContent.classList.remove('scale-95');
                    modalContent.classList.add('scale-100');
                }
            });

            if (window.showToast) {
                window.showToast(`Format "${title}" dipilih. Silakan tentukan paket bank soal!`, 'info');
            }
        }
    });
</script>
@endpush
