<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Tunggu Kuis - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Boxicons CDN (Sesuai Aturan Library Ikon Proyek) -->
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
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
                    },
                    backgroundImage: {
                        'grid-pattern': "url(\"data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h40v40H0V0zm1 1h38v38H1V1z' fill='%23e2e8f0' fill-opacity='0.4' fill-rule='evenodd'/%3E%3C/svg%3E\")",
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-brand-surface bg-grid-pattern font-sans text-brand-dark antialiased min-h-screen flex flex-col justify-between selection:bg-brand-emerald selection:text-white p-4 sm:p-6">

    <!-- Header Mobile -->
    <header class="w-full max-w-md mx-auto flex items-center justify-between py-2">
        <div class="flex items-center gap-2">
            <img src="{{ asset('logosmp.png') }}" alt="Logo SMP Islam Parung" class="h-8 w-auto">
            <span class="text-xs font-extrabold tracking-wider text-slate-800 uppercase">QuizMaster</span>
        </div>

        <div class="flex items-center gap-2">
            @if(!empty($session->class_name))
                <div class="px-2.5 py-1 bg-amber-50 border border-amber-200 rounded-full text-xs font-bold text-amber-800 shadow-sm flex items-center gap-1">
                    <i class="bx bxs-graduation text-amber-600"></i>
                    <span>Kelas {{ $session->class_name }}</span>
                </div>
            @endif
            <div class="px-3 py-1 bg-white border border-slate-200 rounded-full text-xs font-mono font-bold text-slate-700 shadow-sm">
                PIN: {{ $session->room_code }}
            </div>
            <a href="{{ route('game.leave', ['room_code' => $session->room_code]) }}" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-full text-xs font-bold text-rose-600 transition flex items-center gap-1 shadow-sm" title="Keluar dari Ruang Tunggu">
                <i class="bx bx-log-out"></i>
                <span>Keluar</span>
            </a>
        </div>
    </header>

    <!-- Konten Utama: Kartu Siswa di Waiting Room -->
    <main class="flex-grow flex items-center justify-center w-full py-6">
        <div class="w-full max-w-md text-center space-y-6">
            
            <!-- Card Profil Siswa -->
            <div id="playerCard" class="bg-white border-2 border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm space-y-4 transition-all duration-300">
                
                <!-- Lingkaran Avatar Siswa -->
                @php
                    $participantAvatar = $participant->avatar ?? 'avatar_cowo_1';
                    $avatarFile = str_ends_with($participantAvatar, '.png') ? $participantAvatar : $participantAvatar . '.png';
                    if (!file_exists(public_path('avatars/' . $avatarFile))) {
                        $avatarFile = 'avatar_cowo_1.png';
                    }
                @endphp
                <div id="playerAvatarBox" class="w-24 h-24 sm:w-28 sm:h-28 mx-auto rounded-3xl bg-white border-4 border-emerald-100 flex items-center justify-center shadow-md transition-all duration-300 relative overflow-hidden group p-1">
                    <img id="playerAvatarImg" src="{{ asset('avatars/' . $avatarFile) }}" alt="Avatar Siswa" class="w-full h-full object-cover rounded-2xl drop-shadow-sm transition-transform duration-300 group-hover:scale-105">
                </div>

                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Nama Kamu</span>
                    <h1 id="playerNameDisplay" class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        {{ $participant ? $participant->student_name : 'Menunggu Profil...' }}
                    </h1>
                </div>

                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-50 text-brand-emerald text-xs font-bold border border-emerald-200">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-600"></span>
                    </span>
                    <span id="statusConnectionText">{{ $participant ? 'Terhubung ke Kelas' : 'Isi nama terlebih dahulu' }}</span>
                </div>

                <!-- Badge Kelompok Siswa (Muncul saat dibagi kelompok oleh Guru) -->
                @php
                    $myTeam = $participant ? $participant->team : null;
                    $myGroupDef = ($myTeam && isset($groupDefinitions[$myTeam])) ? $groupDefinitions[$myTeam] : null;
                @endphp
                <div id="playerTeamBadgeBox" class="{{ $myGroupDef ? 'flex' : 'hidden' }} flex-col items-center gap-2 pt-1">
                    <div id="playerTeamBadge" class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-xs sm:text-sm font-black shadow-xs border transition-all {{ $myGroupDef ? ($myGroupDef['badge_bg'] ?? 'bg-slate-100') . ' ' . ($myGroupDef['border_class'] ?? 'border-slate-300') . ' ' . ($myGroupDef['text_class'] ?? 'text-slate-800') : 'bg-slate-100 text-slate-700 border-slate-300' }}">
                        <i class="bx bxs-flag-alt text-base" aria-hidden="true"></i>
                        <span id="playerTeamName">{{ $myGroupDef['name'] ?? ($myTeam ? 'Kelompok ' . $myTeam : '') }}</span>
                    </div>

                    <!-- Tombol Ganti Kelompok (Aktif jika mode murid pilih sendiri dibuka guru) -->
                    <button type="button" id="btnChangeGroup" class="hidden text-xs font-bold text-slate-500 hover:text-brand-emerald hover:underline transition-all flex items-center gap-1 active:scale-95">
                        <i class="bx bx-transfer-alt text-sm"></i>
                        <span>Ganti Kelompok</span>
                    </button>
                </div>
            </div>

            <!-- Card Informasi Sesi & Penanda Kelas -->
            <div class="bg-slate-900 text-white rounded-3xl p-6 shadow-md border border-slate-800 space-y-3 relative overflow-hidden text-left">
                <!-- Background Accent Glow -->
                <div class="absolute -right-6 -bottom-6 w-28 h-28 bg-brand-emerald/20 rounded-full blur-xl pointer-events-none"></div>

                <div class="flex items-center justify-between gap-2 border-b border-slate-800 pb-3">
                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-slate-400">
                        Ruang Kuis
                    </span>
                    @if(!empty($session->class_name))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-yellow/20 text-brand-yellow border border-yellow-500/30 text-xs font-black tracking-wider uppercase shadow-xs">
                            <i class="bx bxs-graduation text-sm"></i>
                            <span>Kelas {{ $session->class_name }}</span>
                        </span>
                    @endif
                </div>

                <div class="space-y-1 text-center py-1">
                    <span class="text-[11px] font-bold uppercase tracking-widest text-brand-yellow block">
                        Materi Evaluasi
                    </span>
                    <h2 class="text-lg sm:text-xl font-black text-white leading-snug">
                        {{ $session->quiz_title }}
                    </h2>
                </div>

                <div class="pt-3 border-t border-slate-800 flex items-center justify-center gap-2 text-xs text-slate-300">
                    <i class="bx bx-tv text-lg text-brand-yellow animate-bounce" aria-hidden="true"></i>
                    <span>Perhatikan layar proyektor kelas!</span>
                </div>
            </div>

            <p class="text-xs text-slate-400 leading-relaxed px-4">
                Pertanyaan akan otomatis muncul saat Gurumu menekan tombol mulai. Jangan tutup layar ini.
            </p>

        </div>
    </main>

    <!-- Footer Mobile -->
    <footer class="w-full max-w-md mx-auto text-center py-2 text-[11px] text-slate-400">
        &copy; 2026 SMP Islam Parung &bull; Portal Siswa
    </footer>

    <!-- ============================================================== -->
    <!-- MODAL POP-UP: INPUT NAMA & SELECT KARAKTER IKON               -->
    <!-- ============================================================== -->
    <div id="modalPlayerRegister" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/75 backdrop-blur-sm {{ $participant ? 'hidden' : '' }}" role="dialog" aria-modal="true" aria-labelledby="registerModalTitle">
        <div id="modalPlayerContent" class="w-full max-w-md bg-white rounded-3xl p-6 sm:p-8 shadow-2xl border border-slate-100 space-y-6 transform scale-95 opacity-0">
            
            <div class="text-center space-y-1">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-amber-50 text-brand-yellow flex items-center justify-center text-3xl">
                    <i class="bx bx-joystick" aria-hidden="true"></i>
                </div>
                <h3 id="registerModalTitle" class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                    Pilih Karakter & Namamu
                </h3>
                <p class="text-xs text-slate-500">
                    Pilih ikon karakter yang kamu suka dan ketik nama panggilanmu.
                </p>
            </div>

            <!-- Error Box -->
            <div id="registerErrorBox" class="hidden p-3 bg-rose-50 border-l-4 border-rose-500 text-rose-700 rounded-xl text-xs font-semibold items-center gap-2">
                <i class="bx bx-error-circle text-base shrink-0" aria-hidden="true"></i>
                <span id="registerErrorMsg"></span>
            </div>

            <form id="formRegisterPlayer" class="space-y-5">
                @csrf
                
                <!-- 1. Pilihan Jenis Kelamin (Gender Selector) -->
                <div class="space-y-1.5 text-left">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        1. Pilih Jenis Kelamin
                    </label>
                    <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-2xl">
                        <button 
                            type="button" 
                            id="btnGenderCowo" 
                            class="gender-tab-btn min-h-[42px] py-2 px-3 rounded-xl text-xs font-black transition-all flex items-center justify-center gap-1.5 bg-white text-brand-emerald shadow-sm active:scale-95"
                            data-gender="cowo"
                        >
                            <span class="text-base">👦</span>
                            <span>Laki-laki</span>
                            <span class="text-[10px] text-slate-400 font-bold bg-slate-100 px-1.5 py-0.5 rounded-md">24</span>
                        </button>

                        <button 
                            type="button" 
                            id="btnGenderCewe" 
                            class="gender-tab-btn min-h-[42px] py-2 px-3 rounded-xl text-xs font-black transition-all flex items-center justify-center gap-1.5 text-slate-600 hover:text-slate-900 active:scale-95"
                            data-gender="cewe"
                        >
                            <span class="text-base">👧</span>
                            <span>Perempuan</span>
                            <span class="text-[10px] text-slate-400 font-bold bg-slate-100 px-1.5 py-0.5 rounded-md">28</span>
                        </button>
                    </div>
                </div>

                <!-- 2. Pilihan Karakter Avatar (Grid 3D Avatar Sesuai Kelamin) -->
                <div class="space-y-2 text-left">
                    <div class="flex items-center justify-between">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                            2. Pilih Karakter Avatar
                        </span>
                    </div>
                    
                    <!-- Grid Avatar Cowo (24 Pilihan) -->
                    <div id="gridAvatarCowo" class="avatar-grid-container grid grid-cols-4 gap-2 sm:gap-2.5 max-h-52 overflow-y-auto p-1.5 rounded-2xl bg-slate-50 border border-slate-200">
                        @for($i = 1; $i <= 24; $i++)
                            @php $cowoName = 'avatar_cowo_' . $i; @endphp
                            <label class="cursor-pointer group relative">
                                <input type="radio" name="avatar" value="{{ $cowoName }}" data-name="{{ $cowoName }}" data-gender="cowo" class="peer sr-only avatar-radio" {{ $i === 1 ? 'checked' : '' }}>
                                <div class="p-1 aspect-square rounded-2xl border-2 border-slate-200 peer-checked:border-brand-emerald peer-checked:bg-emerald-50/80 peer-checked:ring-2 peer-checked:ring-brand-emerald/30 bg-white flex flex-col items-center justify-center transition-all hover:border-slate-300 hover:scale-105 active:scale-95 shadow-sm overflow-hidden">
                                    <img src="{{ asset('avatars/' . $cowoName . '.png') }}" alt="{{ $cowoName }}" class="w-full h-full object-cover rounded-xl" loading="lazy">
                                </div>
                            </label>
                        @endfor
                    </div>

                    <!-- Grid Avatar Cewe (28 Pilihan) -->
                    <div id="gridAvatarCewe" class="avatar-grid-container hidden grid grid-cols-4 gap-2 sm:gap-2.5 max-h-52 overflow-y-auto p-1.5 rounded-2xl bg-slate-50 border border-slate-200">
                        @for($i = 1; $i <= 28; $i++)
                            @php $ceweName = 'avatar_cewe_' . $i; @endphp
                            <label class="cursor-pointer group relative">
                                <input type="radio" name="avatar" value="{{ $ceweName }}" data-name="{{ $ceweName }}" data-gender="cewe" class="peer sr-only avatar-radio">
                                <div class="p-1 aspect-square rounded-2xl border-2 border-slate-200 peer-checked:border-brand-emerald peer-checked:bg-emerald-50/80 peer-checked:ring-2 peer-checked:ring-brand-emerald/30 bg-white flex flex-col items-center justify-center transition-all hover:border-slate-300 hover:scale-105 active:scale-95 shadow-sm overflow-hidden">
                                    <img src="{{ asset('avatars/' . $ceweName . '.png') }}" alt="{{ $ceweName }}" class="w-full h-full object-cover rounded-xl" loading="lazy">
                                </div>
                            </label>
                        @endfor
                    </div>
                </div>

                <!-- 3. Input Nama Panggilan -->
                <div class="space-y-1.5 text-left">
                    <label for="modalStudentName" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        3. Nama Panggilan Siswa
                    </label>
                    <input 
                        type="text" 
                        id="modalStudentName" 
                        name="student_name" 
                        placeholder="Contoh: Rian 7B / Aisyah" 
                        maxlength="30"
                        autocomplete="off"
                        class="w-full min-h-[48px] px-4 py-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-50 transition-all placeholder:font-normal placeholder:text-slate-400"
                        required
                    >
                    <p class="text-[11px] text-slate-400">Gunakan nama yang mudah dikenali oleh gurumu di layar proyektor.</p>
                </div>

                <!-- Tombol Submit Modal -->
                <button 
                    type="submit" 
                    id="btnSubmitPlayer" 
                    class="w-full min-h-[50px] flex items-center justify-center gap-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold text-base py-3 px-6 rounded-2xl transition duration-150 transform active:scale-95 shadow-md">
                    
                    <span id="btnSubmitPlayerText">Gabung ke Kelas</span>
                    <i id="btnSubmitPlayerIcon" class="bx bx-check-circle text-xl" aria-hidden="true"></i>

                    <span id="btnSubmitPlayerSpinner" class="hidden items-center gap-2">
                        <i class="bx bx-loader-alt animate-spin text-xl" aria-hidden="true"></i>
                        <span>Menyimpan...</span>
                    </span>
                </button>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- MODAL POP-UP: PILIH KELOMPOK SISWA (KUOTA ADIL & SEIMBANG)     -->
    <!-- ============================================================== -->
    <div id="modalChooseGroup" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm hidden" role="dialog" aria-modal="true" aria-labelledby="chooseGroupModalTitle">
        <div id="modalChooseGroupContent" class="w-full max-w-lg bg-white rounded-3xl p-6 sm:p-7 shadow-2xl border border-slate-100 space-y-4 transform scale-95 opacity-0 max-h-[90vh] flex flex-col">
            
            <div class="text-center space-y-1 shrink-0">
                <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl shadow-xs">
                    <i class="bx bx-group" aria-hidden="true"></i>
                </div>
                <h3 id="chooseGroupModalTitle" class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                    Pilih Kelompok Kuis
                </h3>
                <p class="text-xs text-slate-500">
                    Guru telah membuka pemilihan kelompok. Pilih salah satu kelompok yang tersedia di bawah.
                </p>
            </div>

            <!-- Ringkasan Kuota Adil Real-time -->
            <div id="groupQuotaBanner" class="p-3 bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-between text-xs font-semibold text-slate-600 shrink-0">
                <span class="flex items-center gap-1.5">
                    <i class="bx bx-user-check text-slate-500 text-base" aria-hidden="true"></i>
                    <span>Siswa Masuk: <strong id="lblTotalStudents" class="text-slate-900">0</strong></span>
                </span>
                <span class="flex items-center gap-1.5">
                    <i class="bx bx-check-shield text-emerald-600 text-base" aria-hidden="true"></i>
                    <span>Aturan: <strong id="lblQuotaInfo" class="text-emerald-700">Kuota Seimbang</strong></span>
                </span>
            </div>

            <!-- Error Box -->
            <div id="chooseGroupErrorBox" class="hidden p-3 bg-rose-50 border-l-4 border-rose-500 text-rose-700 rounded-xl text-xs font-bold items-center gap-2 shrink-0">
                <i class="bx bx-error-circle text-base shrink-0" aria-hidden="true"></i>
                <span id="chooseGroupErrorMsg"></span>
            </div>

            <!-- Grid Kartu Pilihan Kelompok -->
            <div id="groupChoiceCards" class="grid grid-cols-1 sm:grid-cols-2 gap-3 overflow-y-auto pr-1 py-1 flex-grow">
                <!-- Dynamically rendered by JS -->
            </div>

            <!-- Tombol Tutup / Selesai (Bila sudah memilih kelompok) -->
            <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2 shrink-0">
                <button 
                    type="button" 
                    id="btnCloseChooseGroup" 
                    class="w-full py-3 px-4 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-all border border-slate-200 active:scale-95 flex items-center justify-center gap-1.5"
                >
                    <i class="bx bx-x text-base"></i>
                    <span>Tutup Layar Pilihan</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Vanilla Javascript Interaksi Modal, AJAX, & Status Polling -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const hasParticipant = {{ $participant ? 'true' : 'false' }};
            const roomCode = "{{ $session->room_code }}";
            const registerUrl = "{{ route('game.register_player', ['room_code' => $session->room_code]) }}";
            const statusUrl = "{{ route('game.status', ['room_code' => $session->room_code]) }}";
            const csrfToken = "{{ csrf_token() }}";

            const chooseGroupUrl = "{{ route('game.choose_group', ['room_code' => $session->room_code]) }}";

            const modal = document.getElementById('modalPlayerRegister');
            const modalContent = document.getElementById('modalPlayerContent');
            const form = document.getElementById('formRegisterPlayer');
            const inputName = document.getElementById('modalStudentName');
            const errorBox = document.getElementById('registerErrorBox');
            const errorMsg = document.getElementById('registerErrorMsg');
            const btnSubmit = document.getElementById('btnSubmitPlayer');
            const btnText = document.getElementById('btnSubmitPlayerText');
            const btnIcon = document.getElementById('btnSubmitPlayerIcon');
            const btnSpinner = document.getElementById('btnSubmitPlayerSpinner');

            const playerCard = document.getElementById('playerCard');
            const playerNameDisplay = document.getElementById('playerNameDisplay');
            const playerAvatarImg = document.getElementById('playerAvatarImg');
            const statusConnectionText = document.getElementById('statusConnectionText');
            const avatarRadios = document.querySelectorAll('.avatar-radio');
            const selectedAvatarLabel = document.getElementById('selectedAvatarLabel');

            // Elemen Kelompok Siswa
            const playerTeamBadgeBox = document.getElementById('playerTeamBadgeBox');
            const playerTeamBadge = document.getElementById('playerTeamBadge');
            const playerTeamName = document.getElementById('playerTeamName');
            const btnChangeGroup = document.getElementById('btnChangeGroup');

            const modalChooseGroup = document.getElementById('modalChooseGroup');
            const modalChooseGroupContent = document.getElementById('modalChooseGroupContent');
            const groupChoiceCards = document.getElementById('groupChoiceCards');
            const btnCloseChooseGroup = document.getElementById('btnCloseChooseGroup');
            const chooseGroupErrorBox = document.getElementById('chooseGroupErrorBox');
            const chooseGroupErrorMsg = document.getElementById('chooseGroupErrorMsg');
            const lblTotalStudents = document.getElementById('lblTotalStudents');
            const lblQuotaInfo = document.getElementById('lblQuotaInfo');

            let currentMyTeam = {{ ($participant && $participant->team) ? $participant->team : 'null' }};
            let lastGroupDivision = null;
            let isChoosingGroup = false;
            let userManuallyClosedModal = false;

            const groupColorMap = {
                1: { name: 'Kelompok 1 (Merah)', short: 'Kelompok 1', colorName: 'Merah', badgeClass: 'bg-rose-50 text-rose-700 border-rose-300', dotClass: 'bg-rose-500', barBg: 'bg-rose-500', cardBg: 'bg-rose-50/40 hover:bg-rose-50', cardBorder: 'border-rose-200 hover:border-rose-400', btnClass: 'bg-rose-500 hover:bg-rose-600 text-white' },
                2: { name: 'Kelompok 2 (Biru)', short: 'Kelompok 2', colorName: 'Biru', badgeClass: 'bg-sky-50 text-sky-700 border-sky-300', dotClass: 'bg-sky-500', barBg: 'bg-sky-500', cardBg: 'bg-sky-50/40 hover:bg-sky-50', cardBorder: 'border-sky-200 hover:border-sky-400', btnClass: 'bg-sky-500 hover:bg-sky-600 text-white' },
                3: { name: 'Kelompok 3 (Hijau)', short: 'Kelompok 3', colorName: 'Hijau', badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-300', dotClass: 'bg-emerald-500', barBg: 'bg-emerald-500', cardBg: 'bg-emerald-50/40 hover:bg-emerald-50', cardBorder: 'border-emerald-200 hover:border-emerald-400', btnClass: 'bg-emerald-500 hover:bg-emerald-600 text-white' },
                4: { name: 'Kelompok 4 (Kuning)', short: 'Kelompok 4', colorName: 'Kuning', badgeClass: 'bg-amber-50 text-amber-800 border-amber-300', dotClass: 'bg-amber-500', barBg: 'bg-amber-500', cardBg: 'bg-amber-50/40 hover:bg-amber-50', cardBorder: 'border-amber-200 hover:border-amber-400', btnClass: 'bg-amber-500 hover:bg-amber-600 text-white' },
                5: { name: 'Kelompok 5 (Ungu)', short: 'Kelompok 5', colorName: 'Ungu', badgeClass: 'bg-purple-50 text-purple-700 border-purple-300', dotClass: 'bg-purple-500', barBg: 'bg-purple-500', cardBg: 'bg-purple-50/40 hover:bg-purple-50', cardBorder: 'border-purple-200 hover:border-purple-400', btnClass: 'bg-purple-500 hover:bg-purple-600 text-white' },
                6: { name: 'Kelompok 6 (Oranye)', short: 'Kelompok 6', colorName: 'Oranye', badgeClass: 'bg-orange-50 text-orange-700 border-orange-300', dotClass: 'bg-orange-500', barBg: 'bg-orange-500', cardBg: 'bg-orange-50/40 hover:bg-orange-50', cardBorder: 'border-orange-200 hover:border-orange-400', btnClass: 'bg-orange-500 hover:bg-orange-600 text-white' },
                7: { name: 'Kelompok 7 (Teal)', short: 'Kelompok 7', colorName: 'Teal', badgeClass: 'bg-teal-50 text-teal-700 border-teal-300', dotClass: 'bg-teal-500', barBg: 'bg-teal-500', cardBg: 'bg-teal-50/40 hover:bg-teal-50', cardBorder: 'border-teal-200 hover:border-teal-400', btnClass: 'bg-teal-500 hover:bg-teal-600 text-white' },
                8: { name: 'Kelompok 8 (Pink)', short: 'Kelompok 8', colorName: 'Pink', badgeClass: 'bg-pink-50 text-pink-700 border-pink-300', dotClass: 'bg-pink-500', barBg: 'bg-pink-500', cardBg: 'bg-pink-50/40 hover:bg-pink-50', cardBorder: 'border-pink-200 hover:border-pink-400', btnClass: 'bg-pink-500 hover:bg-pink-600 text-white' },
            };

            // Gender Switcher Logic
            const btnGenderCowo = document.getElementById('btnGenderCowo');
            const btnGenderCewe = document.getElementById('btnGenderCewe');
            const gridAvatarCowo = document.getElementById('gridAvatarCowo');
            const gridAvatarCewe = document.getElementById('gridAvatarCewe');

            function switchGender(gender) {
                if (gender === 'cowo') {
                    btnGenderCowo.classList.add('bg-white', 'text-brand-emerald', 'shadow-sm');
                    btnGenderCowo.classList.remove('text-slate-600');
                    btnGenderCewe.classList.remove('bg-white', 'text-brand-emerald', 'shadow-sm');
                    btnGenderCewe.classList.add('text-slate-600');

                    gridAvatarCowo.classList.remove('hidden');
                    gridAvatarCewe.classList.add('hidden');

                    const checkedRadio = document.querySelector('input[name="avatar"]:checked');
                    if (!checkedRadio || checkedRadio.getAttribute('data-gender') !== 'cowo') {
                        const firstCowo = gridAvatarCowo.querySelector('input[name="avatar"]');
                        if (firstCowo) {
                            firstCowo.checked = true;
                            firstCowo.dispatchEvent(new Event('change'));
                        }
                    }
                } else {
                    btnGenderCewe.classList.add('bg-white', 'text-brand-emerald', 'shadow-sm');
                    btnGenderCewe.classList.remove('text-slate-600');
                    btnGenderCowo.classList.remove('bg-white', 'text-brand-emerald', 'shadow-sm');
                    btnGenderCowo.classList.add('text-slate-600');

                    gridAvatarCewe.classList.remove('hidden');
                    gridAvatarCowo.classList.add('hidden');

                    const checkedRadio = document.querySelector('input[name="avatar"]:checked');
                    if (!checkedRadio || checkedRadio.getAttribute('data-gender') !== 'cewe') {
                        const firstCewe = gridAvatarCewe.querySelector('input[name="avatar"]');
                        if (firstCewe) {
                            firstCewe.checked = true;
                            firstCewe.dispatchEvent(new Event('change'));
                        }
                    }
                }
            }

            btnGenderCowo?.addEventListener('click', () => switchGender('cowo'));
            btnGenderCewe?.addEventListener('click', () => switchGender('cewe'));

            // Listen radio change untuk update label dan preview real-time
            avatarRadios.forEach(radio => {
                radio.addEventListener('change', () => {
                    if (radio.checked) {
                        const avatarVal = radio.value;
                        if (selectedAvatarLabel) selectedAvatarLabel.textContent = avatarVal;
                        if (playerAvatarImg) {
                            const fileName = avatarVal.endsWith('.png') ? avatarVal : (avatarVal + '.png');
                            playerAvatarImg.src = `/avatars/${fileName}`;
                        }
                    }
                });
            });

            // 1. Fungsi Buka & Tutup Modal dengan Animasi JS (Web Animations API)
            function showModal() {
                modal.classList.remove('hidden');
                if (prefersReduced) {
                    modalContent.style.opacity = '1';
                    modalContent.style.transform = 'scale(1)';
                    inputName.focus();
                    return;
                }
                modalContent.animate([
                    { opacity: 0, transform: 'scale(0.9) translateY(12px)' },
                    { opacity: 1, transform: 'scale(1) translateY(0)' }
                ], { duration: 280, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' });
                
                setTimeout(() => inputName.focus(), 300);
            }

            function hideModal() {
                if (prefersReduced) {
                    modal.classList.add('hidden');
                    return;
                }
                const anim = modalContent.animate([
                    { opacity: 1, transform: 'scale(1) translateY(0)' },
                    { opacity: 0, transform: 'scale(0.9) translateY(12px)' }
                ], { duration: 200, easing: 'ease-in', fill: 'forwards' });

                anim.onfinish = () => modal.classList.add('hidden');
            }

            // Jika siswa belum mengisi nama & karakter, buka modal langsung
            if (!hasParticipant) {
                showModal();
            }

            // 2. Submit AJAX Registrasi Player dari Modal
            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                const nameVal = inputName.value.trim();
                const selectedAvatar = document.querySelector('input[name="avatar"]:checked')?.value || 'avatar_cowo_1';

                if (nameVal.length < 2) {
                    showError('Nama minimal 2 karakter.');
                    shakeElement(modalContent);
                    return;
                }

                // UI loading
                btnSubmit.disabled = true;
                btnSubmit.classList.add('opacity-90', 'cursor-not-allowed');
                btnText.classList.add('hidden');
                btnIcon.classList.add('hidden');
                btnSpinner.classList.remove('hidden');
                btnSpinner.classList.add('flex');
                errorBox.classList.add('hidden');

                try {
                    const response = await fetch(registerUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            student_name: nameVal,
                            avatar: selectedAvatar
                        })
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal menyimpan profil.');
                    }

                    // Berhasil: Update kartu siswa di halaman waiting room
                    playerNameDisplay.textContent = data.data.student_name;
                    const resAvatar = data.data.avatar || selectedAvatar;
                    const resFileName = resAvatar.endsWith('.png') ? resAvatar : (resAvatar + '.png');
                    if (playerAvatarImg) {
                        playerAvatarImg.src = `/avatars/${resFileName}`;
                    }
                    statusConnectionText.textContent = 'Terhubung ke Kelas';

                    // Animasi kartu bergoyang lembut tanda sukses
                    if (!prefersReduced) {
                        playerCard.animate([
                            { transform: 'scale(0.96)' },
                            { transform: 'scale(1.02)' },
                            { transform: 'scale(1)' }
                        ], { duration: 350, easing: 'ease-out' });
                    }

                    if (data.data && data.data.team) {
                        currentMyTeam = data.data.team;
                        updatePlayerTeamBadge(currentMyTeam);
                    }

                    // Tutup modal
                    hideModal();

                    // Segera sinkronkan status
                    checkGameStatus();

                } catch (err) {
                    showError(err.message);
                    shakeElement(modalContent);
                } finally {
                    btnSubmit.disabled = false;
                    btnSubmit.classList.remove('opacity-90', 'cursor-not-allowed');
                    btnText.classList.remove('hidden');
                    btnIcon.classList.remove('hidden');
                    btnSpinner.classList.add('hidden');
                    btnSpinner.classList.remove('flex');
                }
            });

            function showError(msg) {
                errorMsg.textContent = msg;
                errorBox.classList.remove('hidden');
                errorBox.classList.add('flex');
            }

            function shakeElement(el) {
                if (prefersReduced || !el) return;
                el.animate([
                    { transform: 'translateX(0)' },
                    { transform: 'translateX(-6px)' },
                    { transform: 'translateX(6px)' },
                    { transform: 'translateX(-4px)' },
                    { transform: 'translateX(4px)' },
                    { transform: 'translateX(0)' }
                ], { duration: 320, easing: 'ease-in-out' });
            }

            // ==============================================================
            // FUNGSI LOGIKA KELOMPOK SISWA (KUOTA ADIL & SELEKSI INTERAKTIF)
            // ==============================================================
            function updatePlayerTeamBadge(teamId) {
                if (!teamId || !playerTeamBadgeBox || !playerTeamBadge || !playerTeamName) return;

                const def = groupColorMap[teamId] || {
                    name: `Kelompok ${teamId}`,
                    badgeClass: 'bg-slate-100 text-slate-800 border-slate-300',
                    dotClass: 'bg-slate-500'
                };

                playerTeamBadge.className = `inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-xs sm:text-sm font-black shadow-xs border transition-all ${def.badgeClass}`;
                playerTeamName.textContent = def.name;
                playerTeamBadgeBox.classList.remove('hidden');
                playerTeamBadgeBox.classList.add('flex');
            }

            function hidePlayerTeamBadge() {
                if (playerTeamBadgeBox) {
                    playerTeamBadgeBox.classList.add('hidden');
                    playerTeamBadgeBox.classList.remove('flex');
                }
            }

            function showChooseGroupModal() {
                if (!modalChooseGroup) return;
                if (lastGroupDivision) {
                    renderGroupChoiceCards(lastGroupDivision);
                }
                modalChooseGroup.classList.remove('hidden');
                if (prefersReduced) {
                    modalChooseGroupContent.style.opacity = '1';
                    modalChooseGroupContent.style.transform = 'scale(1)';
                    return;
                }
                modalChooseGroupContent.animate([
                    { opacity: 0, transform: 'scale(0.92) translateY(12px)' },
                    { opacity: 1, transform: 'scale(1) translateY(0)' }
                ], { duration: 260, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'forwards' });
            }

            function hideChooseGroupModal() {
                if (!modalChooseGroup || modalChooseGroup.classList.contains('hidden')) return;
                if (prefersReduced) {
                    modalChooseGroup.classList.add('hidden');
                    return;
                }
                const anim = modalChooseGroupContent.animate([
                    { opacity: 1, transform: 'scale(1) translateY(0)' },
                    { opacity: 0, transform: 'scale(0.92) translateY(12px)' }
                ], { duration: 180, easing: 'ease-in', fill: 'forwards' });

                anim.onfinish = () => modalChooseGroup.classList.add('hidden');
            }

            function showChooseGroupError(msg) {
                if (chooseGroupErrorMsg && chooseGroupErrorBox) {
                    chooseGroupErrorMsg.textContent = msg;
                    chooseGroupErrorBox.classList.remove('hidden');
                    chooseGroupErrorBox.classList.add('flex');
                }
            }

            function hideChooseGroupError() {
                if (chooseGroupErrorBox) {
                    chooseGroupErrorBox.classList.add('hidden');
                    chooseGroupErrorBox.classList.remove('flex');
                }
            }

            btnChangeGroup?.addEventListener('click', () => {
                userManuallyClosedModal = false;
                showChooseGroupModal();
            });

            btnCloseChooseGroup?.addEventListener('click', () => {
                userManuallyClosedModal = true;
                hideChooseGroupModal();
            });

            modalChooseGroup?.addEventListener('click', (e) => {
                if (e.target === modalChooseGroup && currentMyTeam) {
                    userManuallyClosedModal = true;
                    hideChooseGroupModal();
                }
            });

            function renderGroupChoiceCards(groupDivision) {
                if (!groupChoiceCards || !groupDivision || !groupDivision.groups) return;

                let totalStudents = 0;
                let minCap = 999;
                let maxCap = 0;

                groupDivision.groups.forEach(g => {
                    const count = g.current_count || 0;
                    const cap = g.max_capacity || 0;
                    totalStudents += count;
                    if (cap < minCap) minCap = cap;
                    if (cap > maxCap) maxCap = cap;
                });

                if (lblTotalStudents) lblTotalStudents.textContent = `${totalStudents} Siswa`;
                if (lblQuotaInfo) {
                    lblQuotaInfo.textContent = minCap === maxCap ? `Maks ${minCap} / kelompok` : `Maks ${minCap} - ${maxCap} / kelompok`;
                }

                let cardsHtml = '';

                groupDivision.groups.forEach(group => {
                    const gid = group.id;
                    const colorDef = groupColorMap[gid] || {
                        name: group.name || `Kelompok ${gid}`,
                        colorName: 'Warna',
                        dotClass: 'bg-slate-500',
                        barBg: 'bg-slate-500',
                        cardBg: 'bg-slate-50 hover:bg-slate-100',
                        cardBorder: 'border-slate-200 hover:border-slate-300',
                        btnClass: 'bg-slate-700 hover:bg-slate-800 text-white'
                    };

                    const isMyCurrent = currentMyTeam === gid;
                    const currentCount = group.current_count || 0;
                    const maxCapacity = group.max_capacity || 10;
                    const isFull = (currentCount >= maxCapacity) && !isMyCurrent;
                    const fillPercent = Math.min(100, Math.round((currentCount / Math.max(1, maxCapacity)) * 100));

                    let cardBorderState = colorDef.cardBorder;
                    let cardBgState = colorDef.cardBg;
                    let cardOpacity = 'opacity-100';

                    if (isMyCurrent) {
                        cardBorderState = 'border-2 border-emerald-500 ring-2 ring-emerald-200';
                        cardBgState = 'bg-emerald-50/60';
                    } else if (isFull) {
                        cardBorderState = 'border border-slate-200';
                        cardBgState = 'bg-slate-50';
                        cardOpacity = 'opacity-70';
                    }

                    cardsHtml += `
                        <div class="relative p-4 rounded-2xl ${cardBgState} ${cardBorderState} ${cardOpacity} transition-all duration-200 flex flex-col justify-between space-y-3 shadow-xs">
                            <div>
                                <div class="flex items-center justify-between gap-1 mb-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-3 h-3 rounded-full ${colorDef.dotClass} shrink-0"></span>
                                        <span class="text-sm font-extrabold text-slate-900">${group.name || colorDef.name}</span>
                                    </div>
                                    ${isMyCurrent ? `
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black border border-emerald-300">
                                            <i class="bx bx-check"></i> Tim Kamu
                                        </span>
                                    ` : (isFull ? `
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black border border-rose-300">
                                            <i class="bx bx-lock-alt"></i> Penuh
                                        </span>
                                    ` : `
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">
                                            Tersedia
                                        </span>
                                    `)}
                                </div>

                                <div class="space-y-1">
                                    <div class="flex items-center justify-between text-[11px] font-bold">
                                        <span class="text-slate-500">Kapasitas Kuota</span>
                                        <span class="${isFull ? 'text-rose-600' : 'text-slate-800'} font-extrabold">${currentCount} / ${maxCapacity} Siswa</span>
                                    </div>
                                    <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                                        <div class="${isFull ? 'bg-rose-500' : colorDef.barBg} h-full transition-all duration-500" style="width: ${fillPercent}%;"></div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                ${isMyCurrent ? `
                                    <button type="button" disabled class="w-full py-2.5 px-3 rounded-xl text-xs font-black bg-emerald-600 text-white cursor-default flex items-center justify-center gap-1.5 shadow-xs">
                                        <i class="bx bx-check-circle text-base"></i>
                                        <span>Sudah Dipilih</span>
                                    </button>
                                ` : (isFull ? `
                                    <button type="button" disabled class="w-full py-2.5 px-3 rounded-xl text-xs font-bold bg-slate-200 text-slate-400 cursor-not-allowed flex items-center justify-center gap-1.5">
                                        <i class="bx bx-lock-alt text-base"></i>
                                        <span>Kuota Penuh</span>
                                    </button>
                                ` : `
                                    <button type="button" onclick="window.selectGameGroup(${gid})" class="w-full py-2.5 px-3 rounded-xl text-xs font-black ${colorDef.btnClass} active:scale-95 transition-all flex items-center justify-center gap-1.5 shadow-sm">
                                        <i class="bx bx-right-arrow-alt text-base"></i>
                                        <span>Pilih Kelompok Ini</span>
                                    </button>
                                `)}
                            </div>
                        </div>
                    `;
                });

                groupChoiceCards.innerHTML = cardsHtml;
            }

            window.selectGameGroup = async function(teamId) {
                if (isChoosingGroup) return;
                isChoosingGroup = true;
                hideChooseGroupError();

                try {
                    const response = await fetch(chooseGroupUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ team: teamId })
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal memilih kelompok.');
                    }

                    currentMyTeam = data.team;
                    updatePlayerTeamBadge(currentMyTeam);

                    if (!prefersReduced && playerCard) {
                        playerCard.animate([
                            { transform: 'scale(0.96)' },
                            { transform: 'scale(1.03)' },
                            { transform: 'scale(1)' }
                        ], { duration: 320, easing: 'ease-out' });
                    }

                    userManuallyClosedModal = false;
                    hideChooseGroupModal();
                } catch (err) {
                    showChooseGroupError(err.message);
                    shakeElement(modalChooseGroupContent);
                    checkGameStatus();
                } finally {
                    isChoosingGroup = false;
                }
            };

            function handleGroupDivisionSync(groupDivision, myTeam) {
                if (myTeam !== undefined && myTeam !== null) {
                    currentMyTeam = myTeam;
                }

                if (groupDivision && groupDivision.is_active) {
                    lastGroupDivision = groupDivision;

                    if (currentMyTeam) {
                        updatePlayerTeamBadge(currentMyTeam);
                    } else {
                        hidePlayerTeamBadge();
                    }

                    if (groupDivision.mode === 'student_choice') {
                        btnChangeGroup?.classList.remove('hidden');

                        if (modalChooseGroup && !modalChooseGroup.classList.contains('hidden')) {
                            renderGroupChoiceCards(groupDivision);
                        } else if (!currentMyTeam && !userManuallyClosedModal) {
                            showChooseGroupModal();
                        }
                    } else {
                        btnChangeGroup?.classList.add('hidden');
                        hideChooseGroupModal();
                    }
                } else {
                    lastGroupDivision = null;
                    currentMyTeam = null;
                    hidePlayerTeamBadge();
                    btnChangeGroup?.classList.add('hidden');
                    hideChooseGroupModal();
                }
            }

            // Inisialisasi awal badge kelompok jika sudah tersimpan di database
            if (currentMyTeam) {
                updatePlayerTeamBadge(currentMyTeam);
            }

            // 3. Polling Status Sesi (Deteksi saat Guru Klik Mulai Kuis & Kelompok)
            async function checkGameStatus() {
                try {
                    const res = await fetch(statusUrl, { credentials: 'same-origin' });
                    if (!res.ok) return;

                    const data = await res.json();

                    if (data.status === 'playing') {
                        window.location.href = "{{ url('/game/' . $session->room_code . '/play') }}";
                    } else if (data.status === 'kicked' || data.is_kicked) {
                        alert(data.message || 'Anda telah dikeluarkan dari ruang kuis oleh Guru pengampu karena nama tidak sesuai.');
                        window.location.href = "{{ url('/join?pin=' . $session->room_code) }}";
                    } else if (data.status === 'finished') {
                        alert('Sesi kuis ini telah diakhiri oleh Guru.');
                        window.location.href = "{{ url('/') }}";
                    } else {
                        // Sinkronisasi status pembagian kelompok
                        handleGroupDivisionSync(data.group_division, data.my_team);
                    }
                } catch (error) {
                    console.error("Gagal memeriksa status game:", error);
                }
            }

            const interval = setInterval(checkGameStatus, 2500);
            window.addEventListener('beforeunload', () => clearInterval(interval));
        });
    </script>
</body>
</html>