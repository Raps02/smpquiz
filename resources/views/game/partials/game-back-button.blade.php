<!-- FLOATING GAME BACK BUTTON & CONFIRMATION MODAL (NEO-BRUTALIST) -->
<style>
    .qm-game-exit-hud {
        position: fixed;
        top: 14px;
        left: 14px;
        z-index: 999998;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    }

    .qm-game-exit-hud.is-inline {
        position: static;
        top: auto;
        left: auto;
        z-index: 20;
        display: inline-flex;
        align-items: center;
    }

    .qm-btn-game-exit {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #FFFFFF;
        color: #1C1917;
        border: 2.5px solid #1C1917;
        border-radius: 12px;
        padding: 8px 14px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 3px 3px 0 #1C1917;
        transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s;
        text-decoration: none;
        user-select: none;
    }

    .qm-btn-game-exit:hover {
        transform: translateY(-2px);
        box-shadow: 4px 4px 0 #1C1917;
        background: #FEF2F2;
        color: #DC2626;
    }

    .qm-btn-game-exit:active {
        transform: translateY(2px);
        box-shadow: 1px 1px 0 #1C1917;
    }

    .qm-btn-game-exit i {
        font-size: 15px;
        color: #DC2626;
    }

    /* Modal Backdrop */
    .qm-exit-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(28, 25, 23, 0.7);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 999999;
        padding: 20px;
        animation: qmFadeIn 0.18s ease-out;
    }

    .qm-exit-modal-backdrop.show {
        display: flex;
    }

    @keyframes qmFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    /* Modal Card */
    .qm-exit-modal-box {
        background: #FFFFFF;
        border: 3px solid #1C1917;
        border-radius: 20px;
        box-shadow: 7px 7px 0 #1C1917;
        padding: 28px 26px;
        width: 100%;
        max-width: 440px;
        text-align: center;
        animation: qmPop 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    @keyframes qmPop {
        from { transform: scale(0.92); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    .qm-exit-icon-wrap {
        width: 60px;
        height: 60px;
        background: #FEE2E2;
        border: 2px solid #1C1917;
        box-shadow: 3px 3px 0 #1C1917;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
        font-size: 26px;
        color: #DC2626;
    }

    .qm-exit-title {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 22px;
        font-weight: 900;
        color: #1C1917;
        margin: 0 0 8px;
    }

    .qm-exit-desc {
        font-size: 14px;
        color: #64748B;
        line-height: 1.5;
        margin: 0 0 24px;
        font-weight: 500;
    }

    .qm-exit-actions {
        display: flex;
        gap: 12px;
    }

    .qm-btn-cancel {
        flex: 1;
        background: #F1F5F9;
        color: #1C1917;
        border: 2px solid #1C1917;
        border-radius: 12px;
        padding: 12px;
        font-size: 14.5px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 3px 3px 0 #1C1917;
        transition: transform 0.15s, box-shadow 0.15s;
    }

    .qm-btn-cancel:hover {
        transform: translateY(-2px);
        box-shadow: 4px 4px 0 #1C1917;
        background: #E2E8F0;
    }

    .qm-btn-confirm {
        flex: 1;
        background: #DC2626;
        color: #FFFFFF;
        border: 2px solid #1C1917;
        border-radius: 12px;
        padding: 12px;
        font-size: 14.5px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 3px 3px 0 #1C1917;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: transform 0.15s, box-shadow 0.15s;
    }

    .qm-btn-confirm:hover {
        transform: translateY(-2px);
        box-shadow: 4px 4px 0 #1C1917;
        color: #FFFFFF;
        background: #B91C1C;
    }

    @media (max-width: 576px) {
        .qm-game-exit-hud {
            top: 10px;
            left: 10px;
        }
        .qm-btn-game-exit span {
            display: none;
        }
        .qm-btn-game-exit {
            padding: 8px 10px;
        }
        .qm-exit-actions {
            flex-direction: column-reverse;
        }
    }
</style>

<div class="qm-game-exit-hud {{ !empty($inlineHud) ? 'is-inline' : '' }}" id="qmGameExitHud" data-inline="{{ !empty($inlineHud) ? '1' : '0' }}">
    <button type="button" class="qm-btn-game-exit" id="qmBtnOpenExitModal" title="{{ !empty($isHost) ? 'Kembali ke Monitor Guru' : 'Keluar Game ke Dashboard' }}">
        <i class="bi {{ !empty($isHost) ? 'bi-display text-primary' : 'bi-door-open-fill text-danger' }}"></i>
        <span>{{ !empty($isHost) ? 'Ke Monitor Guru' : 'Kembali / Keluar' }}</span>
    </button>
</div>

<!-- Modal Konfirmasi Keluar Game -->
<div class="qm-exit-modal-backdrop" id="qmExitModalBackdrop" role="dialog" aria-modal="true" aria-labelledby="qmExitModalTitle">
    <div class="qm-exit-modal-box">
        <div class="qm-exit-icon-wrap">
            {{ !empty($isHost) ? '📊' : '🚪' }}
        </div>
        <h3 class="qm-exit-title" id="qmExitModalTitle">{{ !empty($isHost) ? 'Kembali ke Monitor Guru?' : 'Keluar dari Permainan?' }}</h3>
        <p class="qm-exit-desc">
            {{ !empty($isHost) ? 'Sesi permainan murid tetap berjalan. Kamu bisa kembali ke halaman pantauan Monitor Guru kapan saja.' : 'Permainan sedang berlangsung. Jika kamu keluar sekarang, progres sesi ini mungkin tidak tersimpan. Yakin ingin kembali ke Dashboard?' }}
        </p>
        <div class="qm-exit-actions">
            <button type="button" class="qm-btn-cancel" id="qmBtnCancelExit">
                Lanjut Main
            </button>
            @php
                $exitRoomCode = $room->code ?? $room->room_code ?? ($room_code ?? 'DEMO99');
                $isRealHostSession = !empty($isHost) && !empty($exitRoomCode) && $exitRoomCode !== 'DEMO99';
            @endphp
            @if($isRealHostSession)
                <a href="{{ route('game.teacher-monitor', $exitRoomCode) }}" class="qm-btn-confirm" id="qmBtnConfirmExit" style="background:#4F46E5;">
                    <i class="bi bi-display"></i> Ke Monitor Guru
                </a>
            @else
                <a href="{{ route('game.leave', ['room_code' => $exitRoomCode ?: 'DEMO99']) }}" class="qm-btn-confirm" id="qmBtnConfirmExit">
                    <i class="bi bi-box-arrow-right"></i> Ya, Keluar
                </a>
            @endif
        </div>
    </div>
</div>

@include('partials.prevent-back-cache')
<script>
    (function () {
        function initExitModal() {
            var hud = document.getElementById('qmGameExitHud');
            var modal = document.getElementById('qmExitModalBackdrop');
            var btnOpen = document.getElementById('qmBtnOpenExitModal');
            var btnCancel = document.getElementById('qmBtnCancelExit');
            var btnConfirm = document.getElementById('qmBtnConfirmExit');

            if (!modal || !btnOpen) return;

            if (btnConfirm) {
                btnConfirm.addEventListener('click', function (e) {
                    if (this.href) {
                        e.preventDefault();
                        window.location.replace(this.href);
                    }
                });
            }

            // Pastikan elemen berada langsung di bawah body agar tidak terpotong styling container game (kecuali mode inline di dalam header)
            if (hud && hud.getAttribute('data-inline') !== '1' && hud.parentElement !== document.body) {
                document.body.appendChild(hud);
            }
            if (modal && modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }

            function openModal(e) {
                if (e) e.preventDefault();
                modal.classList.add('show');
            }

            function closeModal(e) {
                if (e) e.preventDefault();
                modal.classList.remove('show');
            }

            btnOpen.addEventListener('click', openModal);
            if (btnCancel) btnCancel.addEventListener('click', closeModal);

            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeModal(e);
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.classList.contains('show')) {
                    closeModal(e);
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initExitModal);
        } else {
            initExitModal();
        }
    })();
</script>
