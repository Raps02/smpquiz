@extends('layouts.dashboard')

@section('title', 'Riwayat Sesi Kuis')
@section('page_title', 'Riwayat Sesi Kuis')
@section('page_subtitle', 'Arsip dan catatan seluruh sesi evaluasi kuis yang pernah dilangsungkan')

@section('content')
<div class="max-w-7xl mx-auto space-y-6 pb-8">

    <!-- Top Filter Bar & Search Form (Backend Powered) -->
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-4 bg-white p-4 sm:p-5 rounded-3xl border border-slate-200/90 shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <!-- Tabs Status Sesi (Backend Navigation) -->
            <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-2xl overflow-x-auto">
                <a href="{{ route('sessions.index', array_filter(array_merge(request()->except('status', 'page'), ['status' => 'all']))) }}" 
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ request('status', 'all') === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua Status
                </a>
                <a href="{{ route('sessions.index', array_filter(array_merge(request()->except('status', 'page'), ['status' => 'live']))) }}" 
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ request('status') === 'live' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Sedang Live
                </a>
                <a href="{{ route('sessions.index', array_filter(array_merge(request()->except('status', 'page'), ['status' => 'finished']))) }}" 
                   class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ request('status') === 'finished' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Sudah Selesai
                </a>
            </div>

            @if((Auth::user()->role ?? '') === 'admin')
                <div class="flex items-center gap-1 p-1 bg-amber-50 rounded-2xl border border-amber-200">
                    <a href="{{ route('sessions.index', array_filter(request()->except('scope', 'page'))) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ request('scope') !== 'all' ? 'bg-amber-500 text-white shadow-xs' : 'text-amber-800 hover:text-amber-950' }}">
                        Sesi Saya
                    </a>
                    <a href="{{ route('sessions.index', array_merge(request()->except('page'), ['scope' => 'all'])) }}" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ request('scope') === 'all' ? 'bg-amber-500 text-white shadow-xs' : 'text-amber-800 hover:text-amber-950' }}">
                        Semua Sesi Sekolah
                    </a>
                </div>
            @endif
        </div>

        <!-- Form Pencarian & Filter Kelas Backend -->
        <form action="{{ route('sessions.index') }}" method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            @if(request('status') && request('status') !== 'all')
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if(request('scope'))
                <input type="hidden" name="scope" value="{{ request('scope') }}">
            @endif

            <!-- Dropdown Filter Kelas -->
            <div class="relative sm:w-44">
                <select name="class_name" onchange="this.form.submit()" class="w-full min-h-[44px] pl-3.5 pr-8 py-2 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all cursor-pointer appearance-none">
                    <option value="all">Semua Kelas</option>
                    @foreach($allClassOptions as $clsOption)
                        <option value="{{ $clsOption }}" {{ request('class_name') === $clsOption ? 'selected' : '' }}>Kelas {{ $clsOption }}</option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            </div>

            <!-- Input Search -->
            <div class="relative flex-1 sm:w-64">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                <input 
                    type="text" 
                    name="search"
                    id="searchSessionInput"
                    value="{{ request('search') }}"
                    placeholder="Cari PIN, kelas, materi..." 
                    class="w-full pl-10 pr-9 py-2 bg-slate-50 border-2 border-slate-200 rounded-2xl text-xs font-semibold text-slate-800 outline-none focus:bg-white focus:border-brand-emerald transition-all min-h-[44px]"
                >
                @if(request('search'))
                    <a href="{{ route('sessions.index', array_filter(request()->except('search', 'page'))) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5" title="Hapus pencarian">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Grid Riwayat Sesi Kuis -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="sessionsList">
        @forelse($sessions as $session)
            @php
                $isLive = in_array($session->status, ['waiting', 'playing']);
                $participantCount = $session->participants->count();
                $formattedPin = strlen($session->room_code) === 6 
                    ? substr($session->room_code, 0, 3) . ' ' . substr($session->room_code, 3) 
                    : $session->room_code;
                $maxScore = $session->participants->max('score') ?? 0;
            @endphp
            <div class="session-card bg-white rounded-3xl border {{ $isLive ? 'border-2 border-rose-200 shadow-sm ring-4 ring-rose-500/10' : 'border-slate-200/90 shadow-sm' }} p-6 flex flex-col justify-between" data-status="{{ $isLive ? 'live' : 'finished' }}" data-class="{{ strtolower($session->class_name ?? '') }}">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if($isLive)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-xs font-bold border border-rose-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600 animate-pulse"></span>
                                    <i data-lucide="radio" class="w-3.5 h-3.5 text-rose-600 animate-pulse"></i>
                                    Live
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">
                                    Selesai
                                </span>
                            @endif

                            @if(!empty($session->class_name))
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 text-xs font-extrabold border border-amber-200">
                                    <i data-lucide="graduation-cap" class="w-3 h-3 text-amber-600"></i>
                                    Kelas {{ $session->class_name }}
                                </span>
                            @endif
                        </div>
                        <span class="text-xs text-slate-400 font-medium shrink-0">
                            {{ $session->created_at ? $session->created_at->format('d M Y') : 'Hari ini' }}
                        </span>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">PIN Kuis</span>
                        <span class="font-mono text-2xl font-black {{ $isLive ? 'text-rose-600' : 'text-slate-800' }} tracking-wider block">
                            {{ $formattedPin }}
                        </span>
                    </div>

                    <h3 class="text-base font-extrabold text-slate-900 leading-snug line-clamp-2">
                        {{ $session->quiz_title }}
                    </h3>

                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <span class="px-2 py-0.5 {{ $session->mode === 'pvp_kelompok' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-100' }} rounded-md font-semibold">
                            {{ $session->mode === 'pvp_kelompok' ? 'Kelompok Tim' : 'Mode Individu' }}
                        </span>
                        <span>&bull;</span>
                        <span class="font-bold text-slate-700">{{ $participantCount }} Siswa</span>
                    </div>
                </div>

                <div class="pt-5 mt-4 border-t border-slate-100 flex items-center justify-between">
                    @if($isLive)
                        <span class="text-xs font-bold text-rose-600">Sedang Berlangsung</span>
                        <a href="{{ route('session.lobby', ['room_code' => $session->room_code]) }}" class="min-h-[40px] px-4 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-extrabold rounded-xl transition-transform active:scale-95 shadow-sm inline-flex items-center gap-1.5">
                            <i data-lucide="tv" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Buka Lobi</span>
                        </a>
                    @else
                        <span class="text-xs font-bold text-emerald-700">Skor Tertinggi: {{ $maxScore }}</span>
                        <a href="{{ route('reports.index', ['session_id' => $session->id]) }}" class="min-h-[36px] px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-xl transition-colors inline-flex items-center gap-1">
                            <i data-lucide="bar-chart-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            <span>Lihat Rekap</span>
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-slate-200/90 p-8 space-y-3">
                <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center mx-auto">
                    <i data-lucide="{{ request('search') || request('class_name') ? 'search-x' : 'inbox' }}" class="w-8 h-8" aria-hidden="true"></i>
                </div>
                @if(request('search') || (request('class_name') && request('class_name') !== 'all') || (request('status') && request('status') !== 'all'))
                    <h4 class="font-bold text-slate-800 text-base">Tidak Ditemukan Sesi yang Cocok</h4>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto">
                        Tidak ada riwayat sesi yang sesuai dengan kriteria filter atau kata kunci "{{ request('search') }}".
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('sessions.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Reset Filter & Pencarian</span>
                        </a>
                    </div>
                @else
                    <h4 class="font-bold text-slate-800 text-base">Belum Ada Sesi Kuis</h4>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto">
                        Mulai sesi kuis baru dari menu navigasi atau klik tombol Mulai Sesi Kuis untuk membagikan kode PIN ke siswa.
                    </p>
                @endif
            </div>
        @endforelse
    </div>

    @if($sessions->hasPages())
        <div class="mt-6 flex justify-center">
            {{ $sessions->links() }}
        </div>
    @endif

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabBtns = document.querySelectorAll('.tab-filter-btn');
        const searchInput = document.getElementById('searchSessionInput');
        const filterClassSelect = document.getElementById('filterClassSelect');
        const cards = document.querySelectorAll('.session-card');
        let currentStatus = 'all';
        let currentClass = 'all';

        function applyFilter() {
            const query = searchInput ? searchInput.value.toLowerCase().trim() : '';

            cards.forEach(card => {
                const cardStatus = card.getAttribute('data-status');
                const cardClass = card.getAttribute('data-class') || '';
                const cardText = card.textContent.toLowerCase();
                const matchesStatus = currentStatus === 'all' || cardStatus === currentStatus;
                const matchesClass = currentClass === 'all' || cardClass === currentClass;
                const matchesSearch = cardText.includes(query);

                if (matchesStatus && matchesClass && matchesSearch) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                tabBtns.forEach(b => {
                    b.classList.remove('bg-white', 'text-slate-900', 'shadow-xs');
                    b.classList.add('text-slate-600');
                });
                btn.classList.add('bg-white', 'text-slate-900', 'shadow-xs');
                btn.classList.remove('text-slate-600');
                currentStatus = btn.getAttribute('data-status');
                applyFilter();
            });
        });

        filterClassSelect?.addEventListener('change', () => {
            currentClass = filterClassSelect.value.toLowerCase().trim();
            applyFilter();
        });

        searchInput?.addEventListener('input', applyFilter);
    });
</script>
@endpush
