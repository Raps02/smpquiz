<!-- 1. Quiz Challenge Modal -->
<div class="playground-modal-backdrop" id="quizModalBackdrop">
    <div class="playground-modal-box">
        <div class="quiz-modal-header">
            <div class="quiz-badge-station">
                <i class="bi bi-geo-alt-fill"></i>
                <span id="quizPosTitle">Pos Kuis #1</span>
            </div>
            <div style="font-size: 14px; font-weight: 700; color: #94a3b8;" id="quizTimeRemaining">
                <i class="bi bi-clock me-1"></i> <span id="quizTimerText">30s</span>
            </div>
        </div>

        <!-- Timer progress bar -->
        <div class="quiz-timer-bar-wrap">
            <div class="quiz-timer-bar-fill" id="quizTimerBar"></div>
        </div>

        <!-- Question Prompt -->
        <div class="quiz-question-text" id="quizQuestionText">
            Pertanyaan soal akan muncul di sini...
        </div>

        <!-- Question Image Container (if available) -->
        <div id="quizQuestionImageWrap" style="display:none; text-align:center; margin: 10px 0 16px;">
            <img id="quizQuestionImage" src="" alt="Gambar Soal" style="max-height:220px; max-width:100%; border-radius:12px; border:2px solid rgba(255,255,255,0.15); box-shadow:0 4px 14px rgba(0,0,0,0.3); object-fit:contain;">
        </div>

        <!-- Options Container -->
        <div class="quiz-options-grid" id="quizOptionsContainer">
            <!-- Dynamically populated by engine -->
        </div>

        <!-- Feedback Alert Box -->
        <div class="quiz-feedback-box" id="quizFeedbackBox">
            <i class="bi bi-info-circle-fill fs-5" id="quizFeedbackIcon"></i>
            <span id="quizFeedbackText">Jawabanmu tercatat!</span>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
            <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" id="btnCloseQuizModal">
                Tutup Sementara (Kembali ke Taman)
            </button>
        </div>
    </div>
</div>

<!-- 2. Victory & Celebration Modal -->
<div class="playground-modal-backdrop" id="victoryModalBackdrop">
    <div class="playground-modal-box victory-content">
        <div class="victory-trophy">
            <img src="{{ asset('asset-taman-kuis/3x/ui/ikon_piala.png') }}" width="64" height="64" style="image-rendering:pixelated;">
        </div>
        <h2 class="victory-title" id="victoryModalTitle">Misi Taman Selesai!</h2>
        <p id="victoryModalDesc" style="color: #cbd5e1; font-size: 15px;">
            Luar biasa! Kamu telah berhasil menaklukkan seluruh pos pertanyaan di Taman Petualangan.
        </p>

        <div class="victory-stats-grid">
            <div class="victory-stat-card">
                <div class="victory-stat-val" id="victoryFinalScore">0</div>
                <div class="victory-stat-lbl">Skor Akhir</div>
            </div>
            <div class="victory-stat-card">
                <div class="victory-stat-val" id="victoryTotalAnswered">0/0</div>
                <div class="victory-stat-lbl">Pos Selesai</div>
            </div>
            <div class="victory-stat-card">
                <div class="victory-stat-val" id="victoryAccuracy">100%</div>
                <div class="victory-stat-lbl">Akurasi</div>
            </div>
        </div>

        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 10px;">
            <button class="btn btn-outline-light rounded-pill px-4" id="btnContinueExploring">
                <i class="bi bi-controller me-1"></i> Jelajah Taman Lagi
            </button>
            <a href="{{ !empty($isHost) ? route('dashboard') : url('/') }}" class="btn-playground-primary">
                <i class="bi bi-house-door-fill"></i> {{ !empty($isHost) ? 'Ke Dashboard' : 'Selesai & Ke Beranda' }}
            </a>
        </div>
    </div>
</div>

<!-- 3. Avatar Customizer Modal -->
<div class="playground-modal-backdrop" id="avatarModalBackdrop">
    <div class="playground-modal-box" style="max-width: 680px;">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h4 class="m-0" style="font-family: var(--font-fun); font-weight: 700;">
                🎨 Pilih Karakter Siswa
            </h4>
            <button type="button" class="btn-close btn-close-white" id="btnCloseAvatarModal"></button>
        </div>

        <p style="color: #94a3b8; font-size: 13px;">
            Pilih karakter siswa yang kamu sukai untuk menjelajahi Taman Petualangan:
        </p>

        @php
            $charList = [
                ['key' => 'siswa_putra_1', 'name' => 'Putra 1 (SMP)'],
                ['key' => 'siswa_putra_2', 'name' => 'Putra 2 (Pramuka)'],
                ['key' => 'siswa_putra_3', 'name' => 'Putra 3 (Jaket)'],
                ['key' => 'siswa_putra_4', 'name' => 'Putra 4 (Olahraga)'],
                ['key' => 'siswa_putri_1', 'name' => 'Putri 1'],
                ['key' => 'siswa_putri_2', 'name' => 'Putri 2'],
                ['key' => 'siswa_putri_hijab_1', 'name' => 'Putri Hijab 1'],
                ['key' => 'siswa_putri_hijab_2', 'name' => 'Putri Hijab 2'],
            ];

            if (($themeMode ?? '') === 'taman_pantai') {
                $charList = [
                    ['key' => 'pantai_putra_1', 'name' => 'Putra Pantai 1'],
                    ['key' => 'pantai_putra_2', 'name' => 'Putra Pantai 2'],
                    ['key' => 'pantai_putri', 'name' => 'Putri Pantai'],
                    ['key' => 'pantai_putri_hijab', 'name' => 'Putri Hijab Pantai'],
                ];
            } elseif (($themeMode ?? '') === 'taman_sekolah') {
                $charList = [
                    ['key' => 'olahraga_putra', 'name' => 'Olahraga Putra'],
                    ['key' => 'olahraga_putri', 'name' => 'Olahraga Putri'],
                    ['key' => 'pramuka_putra', 'name' => 'Pramuka Putra'],
                    ['key' => 'pramuka_putri_hijab', 'name' => 'Pramuka Putri Hijab'],
                ];
            }
        @endphp

        <div class="character-selection-grid" id="characterSelectionGrid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; margin: 20px 0;">
            @foreach ($charList as $idx => $char)
                <button type="button" class="char-select-card {{ $idx === 0 ? 'active' : '' }}" data-char="{{ $char['key'] }}">
                    <div class="char-sprite-box" style="width: 48px; height: 72px; overflow: hidden; margin: 0 auto 8px; background: rgba(255,255,255,0.06); border-radius: 10px; display:flex;">
                        <img src="{{ asset('asset-taman-kuis/' . ($assetSub ?? '3x') . '/karakter/' . $char['key'] . '.png') }}" style="width: 192px; height: 288px; object-fit: none; object-position: 0 0; image-rendering: pixelated;">
                    </div>
                    <div class="char-name">{{ $char['name'] }}</div>
                </button>
            @endforeach
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="button" class="btn-playground-primary" id="btnSaveAvatar">
                <i class="bi bi-check-lg"></i> Pakai Karakter Ini
            </button>
        </div>
    </div>
</div>
