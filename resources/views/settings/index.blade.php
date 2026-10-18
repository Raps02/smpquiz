@extends('layouts.dashboard')

@section('title', 'Pengaturan')
@section('page_title', 'Pengaturan & Preferensi')
@section('page_subtitle', 'Konfigurasi akun pengajar dan preferensi pelaksanaan kuis interaktif')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-8">

    <!-- Flash Alert Success / Errors -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-brand-emerald flex items-center justify-between gap-3 shadow-xs animate-fadeIn">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-bold">
                <i data-lucide="circle-check" class="w-5 h-5 shrink-0 stroke-[2.5]" aria-hidden="true"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 p-1">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>
    @endif

    @if(session('warning'))
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center justify-between gap-3 shadow-xs animate-fadeIn">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-bold">
                <i data-lucide="triangle-alert" class="w-5 h-5 shrink-0 stroke-[2.5]" aria-hidden="true"></i>
                <span>{{ session('warning') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-700 hover:text-amber-900 p-1">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>
    @endif

    @if(session('info'))
        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 flex items-center justify-between gap-3 shadow-xs animate-fadeIn">
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-bold">
                <i data-lucide="info" class="w-5 h-5 shrink-0 stroke-[2.5]" aria-hidden="true"></i>
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-blue-700 hover:text-blue-900 p-1">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 space-y-2 shadow-xs animate-fadeIn">
            <div class="flex items-center gap-2 text-xs sm:text-sm font-extrabold text-rose-800">
                <i data-lucide="circle-alert" class="w-5 h-5 shrink-0 stroke-[2.5]" aria-hidden="true"></i>
                <span>Terjadi kendala pada pengisian formulir:</span>
            </div>
            <ul class="list-disc list-inside text-xs font-semibold pl-2 space-y-1 text-rose-600">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Tab Navigasi Pengaturan (Vanilla JS Tab Switcher) -->
    <div class="flex items-center gap-2 p-1.5 bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-x-auto">
        <button type="button" class="tab-settings-btn flex-1 min-h-[44px] px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-extrabold transition-all bg-brand-emerald text-white shadow-sm flex items-center justify-center gap-2" data-tab="tabProfile">
            <i data-lucide="user" class="w-4 h-4" aria-hidden="true"></i>
            <span>Profil Pengajar</span>
        </button>

        <button type="button" class="tab-settings-btn flex-1 min-h-[44px] px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center justify-center gap-2" data-tab="tabSecurity">
            <i data-lucide="lock" class="w-4 h-4" aria-hidden="true"></i>
            <span>Keamanan Sandi</span>
        </button>

        <button type="button" class="tab-settings-btn flex-1 min-h-[44px] px-4 py-2.5 rounded-2xl text-xs sm:text-sm font-bold transition-all text-slate-600 hover:text-slate-900 flex items-center justify-center gap-2" data-tab="tabPreferences">
            <i data-lucide="sliders-horizontal" class="w-4 h-4" aria-hidden="true"></i>
            <span>Preferensi Kuis</span>
        </button>
    </div>

    <!-- TAB 1: PROFIL PENGAJAR & UPLOAD FOTO -->
    <div id="tabProfile" class="tab-content bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-6">
        <div>
            <h2 class="text-lg font-black text-slate-900">Informasi Pribadi & Foto Profil</h2>
            <p class="text-xs text-slate-500 mt-0.5">Atur identitas akun pengajar dan foto profil yang akan tampil di seluruh antarmuka sistem</p>
        </div>

        <form action="{{ route('settings.profile.update') }}" method="POST" enctype="multipart/form-data" id="formProfile" class="space-y-6">
            @csrf

            <!-- Area Foto Profil Interaktif -->
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 p-5 rounded-2xl bg-slate-50 border border-slate-200">
                <div class="relative group shrink-0">
                    <img id="avatarPreviewImg" 
                         src="{{ $user->avatar_url }}" 
                         alt="Foto Profil {{ $user->name }}" 
                         class="w-24 h-24 rounded-2xl object-cover ring-4 ring-emerald-500/20 shadow-sm transition-transform duration-200 group-hover:scale-105">
                    
                    <button type="button" 
                            id="btnPickAvatarOverlay" 
                            onclick="document.getElementById('avatarInput').click()" 
                            class="absolute inset-0 bg-slate-950/40 rounded-2xl flex flex-col items-center justify-center text-white opacity-0 group-hover:opacity-100 transition-opacity duration-200 cursor-pointer"
                            title="Ganti Foto">
                        <i data-lucide="camera" class="w-6 h-6 mb-1" aria-hidden="true"></i>
                        <span class="text-[10px] font-bold">Ganti</span>
                    </button>
                </div>

                <div class="text-center sm:text-left space-y-2 flex-1 min-w-0">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 truncate">{{ $user->name }}</h3>
                        <p class="text-xs text-slate-500 font-medium">{{ $user->email }}</p>
                    </div>

                    <!-- Input File Avatar (Hidden) -->
                    <input type="file" name="avatar" id="avatarInput" accept="image/png,image/jpeg,image/jpg,image/webp,image/gif" class="hidden">

                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 pt-1">
                        <button type="button" 
                                onclick="document.getElementById('avatarInput').click()" 
                                class="min-h-[38px] px-3.5 py-1.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white rounded-xl text-xs font-bold transition-all shadow-xs inline-flex items-center gap-1.5 active:scale-95">
                            <i data-lucide="cloud-upload" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Pilih Foto Baru</span>
                        </button>

                        @if($user->avatar)
                            <button type="button" 
                                    id="btnDeleteAvatar" 
                                    class="min-h-[38px] px-3.5 py-1.5 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 rounded-xl text-xs font-bold transition-colors inline-flex items-center gap-1.5">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                <span>Hapus Foto</span>
                            </button>
                        @endif
                    </div>

                    <div id="fileChosenBadge" class="hidden text-xs text-brand-emerald font-bold items-center gap-1.5">
                        <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]" aria-hidden="true"></i>
                        <span id="fileChosenName">Foto baru dipilih</span>
                    </div>

                    <p class="text-[11px] text-slate-400">
                        Format didukung: JPG, PNG, WEBP, atau GIF (Maks. 2 MB). Disarankan rasio kotak 1:1.
                    </p>
                </div>
            </div>

            <!-- Form Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="inputName" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Nama Lengkap Guru</label>
                    <input type="text" 
                           id="inputName" 
                           name="name" 
                           value="{{ old('name', $user->name) }}" 
                           required 
                           class="w-full min-h-[46px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald transition-all">
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Mata Pelajaran Diampu</label>
                        @if($user->role === 'guru')
                            <button type="button" 
                                    id="btnOpenRequestSubjectModal" 
                                    class="text-xs font-extrabold text-brand-emerald hover:text-brand-emeraldHover hover:underline inline-flex items-center gap-1 cursor-pointer">
                                <i data-lucide="circle-plus" class="w-3.5 h-3.5"></i>
                                <span>Ajukan Mapel Baru</span>
                            </button>
                        @endif
                    </div>

                    <div class="p-3 bg-slate-50 border-2 border-slate-200 rounded-xl min-h-[46px] flex flex-wrap items-center gap-2">
                        @if($user->role === 'admin')
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold">
                                <i data-lucide="shield" class="w-3.5 h-3.5 text-amber-600"></i>
                                <span>Akses Penuh Seluruh Mata Pelajaran (Administrator)</span>
                            </span>
                        @else
                            @forelse($approvedSubjects as $subj)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-brand-emerald border border-emerald-200 text-xs font-bold shadow-2xs">
                                    <i data-lucide="book-open" class="w-3.5 h-3.5"></i>
                                    <span>{{ $subj->name }} {{ $subj->code ? '(' . $subj->code . ')' : '' }}</span>
                                </span>
                            @empty
                                @if($pendingSubjects->isEmpty())
                                    <span class="text-xs text-slate-400 italic">Belum ada mata pelajaran aktif yang diampu.</span>
                                @endif
                            @endforelse

                            @foreach($pendingSubjects as $subj)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold" title="Menunggu persetujuan Admin">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span>{{ $subj->name }} (Pending)</span>
                                    <button type="button" 
                                            onclick="if(confirm('Batalkan pengajuan mata pelajaran {{ $subj->name }}?')) document.getElementById('formCancelSubject_{{ $subj->id }}').submit();"
                                            class="text-amber-600 hover:text-rose-600 ml-1 p-0.5 rounded transition-colors"
                                            title="Batalkan pengajuan">
                                        <i data-lucide="x" class="w-3 h-3"></i>
                                    </button>
                                </span>
                            @endforeach
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-400">
                        Mata pelajaran menentukan materi kuis yang dapat Anda buat. Bidang studi baru diajukan ke Administrator Sekolah.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="inputEmail" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Email Sekolah</label>
                    <input type="email" 
                           id="inputEmail" 
                           name="email" 
                           value="{{ old('email', $user->email) }}" 
                           required 
                           class="w-full min-h-[46px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald transition-all">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Hak Akses Sistem</label>
                    <input type="text" 
                           value="{{ $user->role === 'admin' ? 'Administrator Sekolah' : 'Guru / Pengajar' }}" 
                           disabled 
                           class="w-full min-h-[46px] p-3 bg-slate-100 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-500 cursor-not-allowed">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="min-h-[48px] px-6 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-sm inline-flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4 stroke-[2.5]" aria-hidden="true"></i>
                    <span>Simpan Perubahan Profil</span>
                </button>
            </div>
        </form>

        <!-- Hidden Form untuk Hapus Avatar -->
        @if($user->avatar)
            <form id="formDestroyAvatar" action="{{ route('settings.avatar.destroy') }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>

    <!-- TAB 2: KEAMANAN KATA SANDI -->
    <div id="tabSecurity" class="tab-content hidden bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-6">
        <div>
            <h2 class="text-lg font-black text-slate-900">Perbarui Kata Sandi Akun</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pastikan kata sandi baru memiliki minimal 8 karakter dan kombinasi huruf serta angka</p>
        </div>

        <form action="{{ route('settings.password.update') }}" method="POST" class="space-y-4 max-w-lg" id="formSecurity">
            @csrf

            <div class="space-y-1.5">
                <label for="currentPassword" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kata Sandi Saat Ini</label>
                <input type="password" 
                       id="currentPassword" 
                       name="current_password" 
                       required 
                       placeholder="••••••••" 
                       class="w-full min-h-[46px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald transition-all">
            </div>

            <div class="space-y-1.5">
                <label for="newPassword" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Kata Sandi Baru</label>
                <input type="password" 
                       id="newPassword" 
                       name="password" 
                       required 
                       placeholder="Minimal 8 karakter" 
                       class="w-full min-h-[46px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald transition-all">
            </div>

            <div class="space-y-1.5">
                <label for="confirmPassword" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Ulangi Kata Sandi Baru</label>
                <input type="password" 
                       id="confirmPassword" 
                       name="password_confirmation" 
                       required 
                       placeholder="Ulangi kata sandi baru" 
                       class="w-full min-h-[46px] p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-900 outline-none focus:bg-white focus:border-brand-emerald transition-all">
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="min-h-[48px] px-6 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-sm inline-flex items-center gap-2">
                    <i data-lucide="key" class="w-4 h-4" aria-hidden="true"></i>
                    <span>Ubah Kata Sandi</span>
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 3: PREFERENSI KUIS -->
    <div id="tabPreferences" class="tab-content hidden bg-white rounded-3xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-6">
        <div>
            <h2 class="text-lg font-black text-slate-900">Preferensi Pelaksanaan Kuis</h2>
            <p class="text-xs text-slate-500 mt-0.5">Sesuaikan pengaturan default untuk setiap sesi kuis yang Anda buka</p>
        </div>

        <div class="space-y-4">
            <!-- Preferensi 1: Musik Lobi -->
            <label class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer hover:bg-emerald-50/30 transition-colors gap-3">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                        <i data-lucide="music" class="w-5 h-5"></i>
                    </div>
                    <div class="space-y-0.5 min-w-0">
                        <span class="text-sm font-extrabold text-slate-900 block truncate">Musik Latar Lobi Kuis</span>
                        <span class="text-xs text-slate-500 line-clamp-1">Putar instrumen musik santai saat siswa menunggu di ruang tunggu</span>
                    </div>
                </div>
                <input type="checkbox" id="prefMusic" class="w-5 h-5 text-brand-emerald rounded cursor-pointer accent-emerald-600 shrink-0" checked>
            </label>

            <!-- Preferensi 2: Tampilkan Papan Skor Langsung (Khusus Live Berwarna Merah) -->
            <label class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer hover:bg-rose-50/30 transition-colors gap-3">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0 shadow-2xs">
                        <i data-lucide="radio" class="w-5 h-5 text-rose-600 animate-pulse"></i>
                    </div>
                    <div class="space-y-0.5 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-extrabold text-slate-900 block">Papan Peringkat Real-Time</span>
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-600 text-[10px] font-black uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                Live
                            </span>
                        </div>
                        <span class="text-xs text-slate-500 line-clamp-1">Tampilkan perolehan skor langsung di layar proyektor setelah setiap soal</span>
                    </div>
                </div>
                <input type="checkbox" id="prefLeaderboard" class="w-5 h-5 text-brand-emerald rounded cursor-pointer accent-emerald-600 shrink-0" checked>
            </label>

            <!-- Preferensi 3: Acak Soal -->
            <label class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer hover:bg-emerald-50/30 transition-colors gap-3">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                        <i data-lucide="shuffle" class="w-5 h-5"></i>
                    </div>
                    <div class="space-y-0.5 min-w-0">
                        <span class="text-sm font-extrabold text-slate-900 block truncate">Acak Urutan Soal & Pilihan</span>
                        <span class="text-xs text-slate-500 line-clamp-1">Mencegah siswa mencontek posisi jawaban teman di sebelahnya</span>
                    </div>
                </div>
                <input type="checkbox" id="prefShuffle" class="w-5 h-5 text-brand-emerald rounded cursor-pointer accent-emerald-600 shrink-0" checked>
            </label>
        </div>

        <div class="pt-4 border-t border-slate-100 flex justify-end">
            <button type="button" id="btnSavePreferences" class="min-h-[48px] px-6 py-2.5 bg-brand-emerald hover:bg-brand-emeraldHover text-white font-extrabold rounded-2xl text-xs sm:text-sm transition-transform active:scale-95 shadow-sm inline-flex items-center gap-2">
                <i data-lucide="check" class="w-4 h-4 stroke-[2.5]" aria-hidden="true"></i>
                <span>Simpan Preferensi</span>
            </button>
        </div>
    </div>

    <!-- Modal Pengajuan Mata Pelajaran Baru (Vanilla JS) -->
    <div id="modalRequestSubject" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs hidden transition-all duration-200">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full p-6 space-y-5 animate-scaleUp">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-brand-emerald flex items-center justify-center">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm">Ajukan Mata Pelajaran</h3>
                        <p class="text-[11px] text-slate-500">Kirim permintaan penugasan bidang studi ke Administrator</p>
                    </div>
                </div>
                <button type="button" id="btnCloseRequestSubjectModal" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors" aria-label="Tutup Modal">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form action="{{ route('settings.subject.request') }}" method="POST" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Pilih Mata Pelajaran</label>
                    <div class="relative">
                        <select name="subject_id" required class="w-full min-h-[46px] px-3.5 pr-8 py-2.5 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald appearance-none cursor-pointer">
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach($allSubjects as $subj)
                                <option value="{{ $subj->id }}">{{ $subj->name }} {{ $subj->code ? '(' . $subj->code . ')' : '' }}</option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Catatan / Kelas yang Diajar (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Contoh: Mengajar Kelas 7A, 7B, dan 8A" class="w-full p-3 bg-slate-50 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald"></textarea>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" id="btnCancelRequestSubject" class="min-h-[44px] px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[44px] px-5 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl shadow-xs inline-flex items-center gap-1.5 active:scale-95 transition-all">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                        <span>Kirim Pengajuan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Forms untuk Batalkan Pengajuan Pending -->
    @foreach($pendingSubjects as $subj)
        <form id="formCancelSubject_{{ $subj->id }}" action="{{ route('settings.subject.cancel', $subj->id) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Tab switcher Vanilla JS
        const tabBtns = document.querySelectorAll('.tab-settings-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-tab');

                tabBtns.forEach(b => {
                    b.classList.remove('bg-brand-emerald', 'text-white', 'shadow-sm');
                    b.classList.add('text-slate-600');
                });
                btn.classList.add('bg-brand-emerald', 'text-white', 'shadow-sm');
                btn.classList.remove('text-slate-600');

                tabContents.forEach(c => c.classList.add('hidden'));
                document.getElementById(targetId)?.classList.remove('hidden');
            });
        });

        // 2. Realtime Avatar Preview saat file dipilih
        const avatarInput = document.getElementById('avatarInput');
        const avatarPreviewImg = document.getElementById('avatarPreviewImg');
        const fileChosenBadge = document.getElementById('fileChosenBadge');
        const fileChosenName = document.getElementById('fileChosenName');

        if (avatarInput && avatarPreviewImg) {
            avatarInput.addEventListener('change', function() {
                const file = this.files && this.files[0];
                if (file) {
                    // Validasi ukuran sisi client (2MB)
                    if (file.size > 2 * 1024 * 1024) {
                        if (window.showToast) {
                            window.showToast('Ukuran file foto melebihi 2 MB!', 'error');
                        } else {
                            alert('Ukuran file foto melebihi 2 MB!');
                        }
                        this.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function(e) {
                        avatarPreviewImg.src = e.target.result;
                        if (fileChosenBadge && fileChosenName) {
                            fileChosenName.textContent = file.name;
                            fileChosenBadge.classList.remove('hidden');
                            fileChosenBadge.classList.add('flex');
                        }
                    };
                    reader.readAsDataURL(file);

                    if (window.showToast) {
                        window.showToast('Foto profil dipilih! Klik "Simpan Perubahan Profil" untuk menyimpan.', 'info');
                    }
                }
            });
        }

        // 3. Konfirmasi Hapus Avatar
        const btnDeleteAvatar = document.getElementById('btnDeleteAvatar');
        if (btnDeleteAvatar) {
            btnDeleteAvatar.addEventListener('click', () => {
                if (confirm('Apakah Anda yakin ingin menghapus foto profil dan kembali ke avatar inisial?')) {
                    document.getElementById('formDestroyAvatar')?.submit();
                }
            });
        }

        // 4. Preferensi Kuis Simpan ke localStorage
        const btnSavePref = document.getElementById('btnSavePreferences');
        if (btnSavePref) {
            btnSavePref.addEventListener('click', () => {
                const pref = {
                    music: document.getElementById('prefMusic')?.checked,
                    leaderboard: document.getElementById('prefLeaderboard')?.checked,
                    shuffle: document.getElementById('prefShuffle')?.checked
                };
                localStorage.setItem('smpquiz_user_preferences', JSON.stringify(pref));
                if (window.showToast) {
                    window.showToast('Preferensi kuis berhasil disimpan!', 'success');
                }
            });

            // Load saved preferences
            const saved = localStorage.getItem('smpquiz_user_preferences');
            if (saved) {
                try {
                    const parsed = JSON.parse(saved);
                    if (document.getElementById('prefMusic')) document.getElementById('prefMusic').checked = parsed.music !== false;
                    if (document.getElementById('prefLeaderboard')) document.getElementById('prefLeaderboard').checked = parsed.leaderboard !== false;
                    if (document.getElementById('prefShuffle')) document.getElementById('prefShuffle').checked = parsed.shuffle !== false;
                } catch(e) {}
            }
        }

        // 5. Modal Pengajuan Mata Pelajaran
        const modalRequest = document.getElementById('modalRequestSubject');
        const btnOpenRequest = document.getElementById('btnOpenRequestSubjectModal');
        const btnCloseRequest = document.getElementById('btnCloseRequestSubjectModal');
        const btnCancelRequest = document.getElementById('btnCancelRequestSubject');

        function openModalRequest() {
            if (!modalRequest) return;
            modalRequest.classList.remove('hidden');
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeModalRequest() {
            if (!modalRequest) return;
            modalRequest.classList.add('hidden');
        }

        if (btnOpenRequest) btnOpenRequest.addEventListener('click', openModalRequest);
        if (btnCloseRequest) btnCloseRequest.addEventListener('click', closeModalRequest);
        if (btnCancelRequest) btnCancelRequest.addEventListener('click', closeModalRequest);
        
        modalRequest?.addEventListener('click', (e) => {
            if (e.target === modalRequest) closeModalRequest();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalRequest && !modalRequest.classList.contains('hidden')) {
                closeModalRequest();
            }
        });

        // 6. Inisialisasi Lucide Icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    });
</script>
@endpush
