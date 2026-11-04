<!-- Modal Buat Soal dengan AI -->
<div id="modalAIGenerator" class="fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="modalAITitle">
    <div class="modalBackdropAI absolute inset-0 bg-black/50"></div>

    <div id="modalAIGeneratorCard" class="relative z-10 flex max-h-[92vh] w-full max-w-2xl scale-95 flex-col overflow-hidden rounded-t-2xl border border-line bg-sheet shadow-2xl transition-transform duration-200 sm:rounded-2xl">

        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <div>
                <h2 id="modalAITitle" class="text-lg font-bold text-ink">Buat soal dengan AI</h2>
                <p class="text-[13px] text-ink-3">Periksa kembali setiap soal sebelum dipakai di kelas.</p>
            </div>
            <button type="button" class="btnTutupModalAI ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
            @php
                $modalUser = Auth::user();
                if (!isset($modalSubjects)) {
                    if (!$modalUser || $modalUser->role === 'admin') {
                        $modalSubjects = \App\Models\Subject::orderBy('name')->get();
                    } else {
                        $modalSubjects = $modalUser->approvedSubjects()->orderBy('name')->get();
                    }
                }
                $aiLocked = $modalUser?->role === 'guru' && $modalSubjects->isEmpty();
            @endphp

            @if($aiLocked)
                <div class="rounded-lg border border-marker/60 bg-marker-tint p-4">
                    <p class="text-sm font-semibold text-ink">Belum ada mata pelajaran yang disetujui</p>
                    <p class="mt-1 text-[13px] text-ink-2">Ajukan mata pelajaran yang Anda ampu di <a href="{{ route('settings.index') }}" class="font-semibold text-school underline">Pengaturan</a>, lalu tunggu persetujuan admin.</p>
                </div>
            @endif

            <form id="formAIGenerator" class="space-y-4">
                @csrf
                <div>
                    <label for="aiSubject" class="ui-label">Mata pelajaran</label>
                    <div class="select-dropdown-wrapper">
                        <select id="aiSubject" name="subject" class="ui-select" required {{ $aiLocked ? 'disabled' : '' }}>
                            @if($modalSubjects->isNotEmpty())
                                @foreach($modalSubjects as $idx => $subj)
                                    <option value="{{ $subj->name }}" {{ $idx === 0 ? 'selected' : '' }}>{{ $subj->name }}{{ $subj->code ? ' (' . $subj->code . ')' : '' }}</option>
                                @endforeach
                            @elseif($modalUser?->role === 'guru')
                                <option value="" disabled selected>Belum ada mata pelajaran</option>
                            @else
                                <option value="IPA Terpadu" selected>IPA Terpadu</option>
                                <option value="Matematika">Matematika</option>
                                <option value="Bahasa Inggris">Bahasa Inggris</option>
                                <option value="Pendidikan Agama Islam">Pendidikan Agama Islam</option>
                            @endif
                        </select>
                    </div>
                </div>

                <div>
                    <label for="aiTopic" class="ui-label">Topik</label>
                    <input type="text" id="aiTopic" name="topic" value="" placeholder="Contoh: Hukum Newton tentang gerak" class="ui-input" required>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="aiQuestionCount" class="ui-label">Jumlah soal</label>
                        <div class="select-dropdown-wrapper">
                            <select id="aiQuestionCount" name="question_count" class="ui-select">
                                <option value="5" selected>5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="aiDifficulty" class="ui-label">Kesulitan</label>
                        <div class="select-dropdown-wrapper">
                            <select id="aiDifficulty" name="difficulty" class="ui-select">
                                <option value="Mudah">Mudah</option>
                                <option value="Sedang" selected>Sedang</option>
                                <option value="Menantang">Menantang</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="aiNotes" class="ui-label">Batasan untuk AI <span class="font-normal text-ink-3">(opsional)</span></label>
                    <textarea id="aiNotes" name="notes" rows="2" placeholder="Contoh: Hanya Hukum Newton I dan II, tanpa rumus hitungan, pakai contoh kegiatan sehari-hari." class="ui-textarea"></textarea>
                </div>

                <div>
                    <label for="aiReference" class="ui-label">Materi rujukan <span class="font-normal text-ink-3">(opsional)</span></label>
                    <textarea id="aiReference" name="reference_material" rows="3" placeholder="Tempel ringkasan materi di sini agar AI hanya memakai fakta dari teks ini." class="ui-textarea"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" id="btnSubmitGenerateAI" class="ui-btn ui-btn-primary w-full sm:w-auto" {{ $aiLocked ? 'disabled' : '' }}>Buat soal</button>
                </div>
            </form>

            <div id="aiLoadingState" class="hidden rounded-lg border border-line bg-sheet-muted px-5 py-8 text-center" role="status">
                <div class="mx-auto h-8 w-8 animate-spin rounded-full border-[3px] border-line border-t-school" aria-hidden="true"></div>
                <p class="mt-3 text-sm font-semibold text-ink">Menyusun soal…</p>
                <p class="mt-1 text-[13px] text-ink-3">Biasanya selesai dalam 10–30 detik.</p>
            </div>

            <div id="aiResultContainer" class="hidden space-y-3">
                <div class="flex flex-col gap-3 rounded-lg border border-school/40 bg-school-tint p-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-semibold text-ink" id="aiResultTitle">Soal berhasil dibuat</p>
                    <button type="button" id="btnApplyAIToEditor" class="ui-btn ui-btn-primary ui-btn-sm">Pakai di editor</button>
                </div>
                <div class="max-h-80 space-y-3 overflow-y-auto" id="aiQuestionsPreviewList"></div>
            </div>
        </div>
    </div>
</div>
