@php
    $currentRoomCode = $room->code ?? $room->room_code ?? $room_code ?? ($session->room_code ?? '');
    $isGameHost = !empty($isHost);
@endphp

{{-- Disembunyikan saat dimuat sebagai tab arena di layar host Sub-Room (kontrol ada di halaman induk) --}}
@if($isGameHost && !empty($currentRoomCode) && empty($isEmbeddedArenaView))
<!-- ============================================================== -->
<!-- FLOATING HOST CONTROLS & REAL-TIME LEADERBOARD MODAL (GURU)    -->
<!-- ============================================================== -->
<style>
    .host-hud-bar {
        position: fixed;
        top: 14px;
        right: 14px;
        z-index: 99999;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: nowrap;
        pointer-events: auto;
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        max-width: calc(100vw - 28px);
    }
    @media (max-width: 640px) {
        .host-hud-bar {
            top: 8px;
            right: 8px;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: flex-end;
            max-width: calc(100vw - 16px);
        }
        .host-hud-btn, .host-badge-chip {
            padding: 5px 8px;
            font-size: 11px;
            border-radius: 9px;
        }
    }
    .host-hud-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
        white-space: nowrap;
        background: rgba(15, 23, 42, 0.92);
        color: #f8fafc;
        border: 1.5px solid rgba(255, 255, 255, 0.16);
        border-radius: 12px;
        padding: 7px 12px;
        font-size: 12.5px;
        font-weight: 800;
        cursor: pointer;
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        box-shadow: 0 4px 16px rgba(0,0,0,0.4);
        transition: all 0.15s ease;
        text-decoration: none;
        user-select: none;
    }
    .host-hud-btn:hover {
        transform: translateY(-2px);
        background: rgba(30, 41, 59, 0.95);
        border-color: rgba(251, 191, 36, 0.6);
        color: #fde68a;
    }
    .host-hud-btn:active {
        transform: translateY(1px);
    }
    .host-hud-btn.primary {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: #0f172a;
        border-color: #fde68a;
        box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35);
    }
    .host-hud-btn.primary:hover {
        background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        color: #000;
    }
    .host-hud-btn.lobby {
        background: rgba(15, 23, 42, 0.92);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.4);
    }
    .host-hud-btn.lobby:hover {
        background: #1e3a8a;
        color: #ffffff;
        border-color: #93c5fd;
    }
    /* Di game yang punya tombol bawaan di pojok kanan atas (mis. "Panel Guru" di game kelompok),
       HUD guru turun ke bawahnya agar tombol game tidak tertutup. */
    .host-hud-bar.below-game-hud {
        top: calc(64px + env(safe-area-inset-top, 0px));
    }
    .host-hud-btn.start {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: #04120c;
        border-color: #6ee7b7;
    }
    .host-hud-btn[hidden] { display: none !important; }
    @media (max-width: 1100px) {
        .host-badge-chip { display: none !important; }
    }
    .host-badge-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
        white-space: nowrap;
        background: rgba(245, 158, 11, 0.15);
        color: #fde68a;
        border: 1px solid rgba(245, 158, 11, 0.4);
        padding: 5px 10px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 0.04em;
    }

    /* Modal Backdrop */
    .host-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.82);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 100000;
        padding: 16px;
        animation: hostFadeIn 0.2s ease-out;
    }
    .host-modal-backdrop.active {
        display: flex;
    }
    @keyframes hostFadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    .host-modal-card {
        background: #0f172a;
        border: 2px solid rgba(255, 255, 255, 0.15);
        border-radius: 24px;
        box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7);
        width: 100%;
        max-width: 680px;
        max-height: 88vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        animation: hostPop 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.25);
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        color: #f8fafc;
    }
    @keyframes hostPop {
        from { transform: scale(0.92); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .host-modal-header {
        padding: 18px 24px;
        background: rgba(30, 41, 59, 0.7);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .host-modal-body {
        padding: 20px 24px;
        overflow-y: auto;
        flex: 1;
    }
    .host-modal-footer {
        padding: 14px 24px;
        background: rgba(30, 41, 59, 0.5);
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .leaderboard-podium {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }
    .podium-card {
        background: rgba(30, 41, 59, 0.6);
        border: 2px solid rgba(255, 255, 255, 0.1);
        border-radius: 18px;
        padding: 14px 10px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .podium-card.first {
        border-color: #fbbf24;
        background: linear-gradient(180deg, rgba(251, 191, 36, 0.15) 0%, rgba(30, 41, 59, 0.8) 100%);
        transform: translateY(-4px);
    }
    .podium-card.second {
        border-color: #cbd5e1;
        background: linear-gradient(180deg, rgba(203, 213, 225, 0.12) 0%, rgba(30, 41, 59, 0.8) 100%);
    }
    .podium-card.third {
        border-color: #f97316;
        background: linear-gradient(180deg, rgba(249, 115, 22, 0.12) 0%, rgba(30, 41, 59, 0.8) 100%);
    }
    .podium-crown {
        font-size: 22px;
        margin-bottom: 4px;
        display: block;
    }
    .podium-name {
        font-weight: 800;
        font-size: 13px;
        color: #fff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: block;
    }
    .podium-score {
        font-weight: 900;
        font-size: 16px;
        color: #fbbf24;
        margin-top: 2px;
        display: block;
    }
    .lb-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .lb-table th {
        text-align: left;
        padding: 8px 12px;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        color: #94a3b8;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    .lb-table td {
        padding: 10px 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        color: #e2e8f0;
    }
    .lb-table tr:hover td {
        background: rgba(255, 255, 255, 0.04);
    }
    .lb-rank-badge {
        width: 26px;
        height: 26px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 11.5px;
        background: rgba(255, 255, 255, 0.08);
        color: #cbd5e1;
    }
    .lb-rank-badge.top-1 { background: #f59e0b; color: #111; }
    .lb-rank-badge.top-2 { background: #94a3b8; color: #111; }
    .lb-rank-badge.top-3 { background: #d97706; color: #fff; }
</style>

<!-- Floating HUD Buttons (Host) -->
@php
    $isDemoPreviewHost = ($currentRoomCode === 'DEMO99');
    $hostLobbyTargetUrl = $isDemoPreviewHost ? route('game.leave', ['room_code' => 'DEMO99']) : route('session.lobby', ['room_code' => $currentRoomCode]);
@endphp
<div class="host-hud-bar" id="hostGameHudBar">
    <span class="host-badge-chip">
        👑 Host / Guru
    </span>

    <button type="button" class="host-hud-btn start" id="btnHostOpenGamePanel" title="Buka Panel Guru untuk memulai, menjeda, atau mengakhiri permainan" hidden>
        <span>▶ Mulai / Panel Game</span>
    </button>

    <button type="button" class="host-hud-btn primary" id="btnHostOpenLeaderboard" title="Lihat Papan Peringkat & Nilai Siswa">
        <span>🏆 Papan Peringkat</span>
        <span id="hostPlayerCountBadge" style="background:rgba(0,0,0,0.3);padding:1px 6px;border-radius:99px;font-size:10.5px;">{{ $isDemoPreviewHost ? 'Preview' : '...' }}</span>
    </button>

    <a href="{{ $hostLobbyTargetUrl }}" class="host-hud-btn lobby" id="btnHostBackToLobby" title="{{ $isDemoPreviewHost ? 'Kembali ke Katalog Game' : 'Kembali ke Layar Lobi Proyektor' }}">
        <span>{{ $isDemoPreviewHost ? '🎮 Katalog Game' : '🏛️ Ke Lobi' }}</span>
    </a>
</div>

<!-- Modal Papan Peringkat Live -->
<div class="host-modal-backdrop" id="hostLeaderboardModal" role="dialog" aria-modal="true" aria-labelledby="hostLbTitle">
    <div class="host-modal-card">
        <div class="host-modal-header">
            <div style="display:flex;align-items:center;gap:10px;">
                <span style="font-size:24px;">🏆</span>
                <div>
                    <h3 id="hostLbTitle" style="margin:0;font-size:16px;font-weight:900;color:#fff;">
                        Papan Peringkat & Nilai Siswa
                    </h3>
                    <span style="font-size:11.5px;color:#94a3b8;">
                        Sesi PIN: <strong style="color:#fbbf24;">{{ $currentRoomCode }}</strong> &bull; Pembaruan Real-time
                    </span>
                </div>
            </div>

            <button type="button" id="btnHostCloseLb" style="background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:#cbd5e1;width:34px;height:34px;border-radius:10px;font-size:16px;cursor:pointer;display:grid;place-items:center;" title="Tutup">
                ✕
            </button>
        </div>

        <div class="host-modal-body">
            <!-- Podium Top 3 -->
            <div class="leaderboard-podium" id="hostLbPodium">
                <div class="podium-card second">
                    <span class="podium-crown">🥈</span>
                    <span class="podium-name" id="podium2Name">-</span>
                    <span class="podium-score" id="podium2Score">0 Pts</span>
                    <span style="font-size:10px;color:#94a3b8;">Peringkat 2</span>
                </div>
                <div class="podium-card first">
                    <span class="podium-crown">👑</span>
                    <span class="podium-name" id="podium1Name">-</span>
                    <span class="podium-score" id="podium1Score">0 Pts</span>
                    <span style="font-size:10px;color:#fbbf24;font-weight:800;">Juara 1</span>
                </div>
                <div class="podium-card third">
                    <span class="podium-crown">🥉</span>
                    <span class="podium-name" id="podium3Name">-</span>
                    <span class="podium-score" id="podium3Score">0 Pts</span>
                    <span style="font-size:10px;color:#94a3b8;">Peringkat 3</span>
                </div>
            </div>

            <!-- Table Siswa -->
            <div style="background:rgba(15,23,42,0.6);border:1px solid rgba(255,255,255,0.08);border-radius:16px;overflow:hidden;">
                <table class="lb-table">
                    <thead>
                        <tr>
                            <th style="width:48px;">Rank</th>
                            <th>Nama Siswa</th>
                            <th style="width:90px;text-align:right;">Skor</th>
                            <th style="width:90px;text-align:center;">Status</th>
                        </tr>
                    </thead>
                    <tbody id="hostLbTableBody">
                        <tr>
                            <td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">
                                Memuat data nilai siswa...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="host-modal-footer">
            <div style="display:flex;align-items:center;gap:6px;font-size:11.5px;color:#94a3b8;">
                <span style="width:7px;height:7px;border-radius:50%;background:#10b981;display:inline-block;animation:blink 1.5s infinite;"></span>
                <span>Sinkronisasi otomatis aktif</span>
            </div>

            <div style="display:flex;gap:8px;">
                <button type="button" class="host-hud-btn" id="btnHostRefreshLb" style="font-size:11.5px;">
                    🔄 Segarkan
                </button>
                <a href="{{ $hostLobbyTargetUrl }}" class="host-hud-btn lobby" style="font-size:11.5px;">
                    {{ $isDemoPreviewHost ? '🎮 Katalog Game' : '🏛️ Ke Lobi Proyektor' }}
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const ROOM_CODE = "{{ $currentRoomCode }}";
        const IS_DEMO_PREVIEW = {{ $isDemoPreviewHost ? 'true' : 'false' }};
        const btnOpen = document.getElementById('btnHostOpenLeaderboard');
        const btnClose = document.getElementById('btnHostCloseLb');
        const modal = document.getElementById('hostLeaderboardModal');
        const btnRefresh = document.getElementById('btnHostRefreshLb');
        const countBadge = document.getElementById('hostPlayerCountBadge');
        let pollTimer = null;

        function openModal() {
            if (!modal) return;
            modal.classList.add('active');
            fetchLeaderboard();
            if (!pollTimer && !IS_DEMO_PREVIEW) {
                pollTimer = setInterval(fetchLeaderboard, 4000);
            }
        }

        function closeModal() {
            if (!modal) return;
            modal.classList.remove('active');
            if (pollTimer) {
                clearInterval(pollTimer);
                pollTimer = null;
            }
        }

        async function fetchLeaderboard() {
            if (IS_DEMO_PREVIEW) {
                if (countBadge) countBadge.textContent = 'Preview';
                const tbody = document.getElementById('hostLbTableBody');
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">Mode Simulasi Preview Aktif — Buat sesi kelas (PIN) untuk merekam papan peringkat siswa secara langsung.</td></tr>';
                }
                return;
            }
            try {
                const res = await fetch(`/session/${ROOM_CODE}/participants`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.success && Array.isArray(data.data)) {
                    renderLeaderboard(data.data);
                }
            } catch (e) {
                console.log('Leaderboard poll error:', e);
            }
        }

        function escapeText(str) {
            return String(str || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function renderLeaderboard(participants) {
            const sorted = [...participants].sort((a, b) => (Number(b.score) || 0) - (Number(a.score) || 0));
            if (countBadge) {
                countBadge.textContent = `${sorted.length} Siswa`;
            }

            // Podium Top 3
            const p1 = sorted[0];
            const p2 = sorted[1];
            const p3 = sorted[2];

            const p1Name = document.getElementById('podium1Name');
            const p1Score = document.getElementById('podium1Score');
            const p2Name = document.getElementById('podium2Name');
            const p2Score = document.getElementById('podium2Score');
            const p3Name = document.getElementById('podium3Name');
            const p3Score = document.getElementById('podium3Score');

            if (p1Name) p1Name.textContent = p1 ? p1.student_name : '-';
            if (p1Score) p1Score.textContent = p1 ? `${p1.score || 0} Pts` : '0 Pts';
            if (p2Name) p2Name.textContent = p2 ? p2.student_name : '-';
            if (p2Score) p2Score.textContent = p2 ? `${p2.score || 0} Pts` : '0 Pts';
            if (p3Name) p3Name.textContent = p3 ? p3.student_name : '-';
            if (p3Score) p3Score.textContent = p3 ? `${p3.score || 0} Pts` : '0 Pts';

            // Table
            const tbody = document.getElementById('hostLbTableBody');
            if (!tbody) return;

            if (sorted.length === 0) {
                tbody.innerHTML = `<tr><td colspan="4" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada siswa yang bergabung di ruangan ini.</td></tr>`;
                return;
            }

            tbody.innerHTML = sorted.map((s, idx) => {
                const rank = idx + 1;
                const topClass = rank === 1 ? 'top-1' : (rank === 2 ? 'top-2' : (rank === 3 ? 'top-3' : ''));
                const teamLabel = s.team ? `<span style="font-size:10px;background:rgba(59,130,246,0.2);color:#93c5fd;padding:2px 6px;border-radius:6px;font-weight:700;margin-left:6px;">Tim ${s.team}</span>` : '';
                return `
                    <tr>
                        <td>
                            <span class="lb-rank-badge ${topClass}">#${rank}</span>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span style="font-weight:800;color:#fff;">${escapeText(s.student_name)}</span>
                                ${teamLabel}
                            </div>
                        </td>
                        <td style="text-align:right;font-weight:900;color:#fbbf24;font-size:14px;">
                            ${Number(s.score) || 0}
                        </td>
                        <td style="text-align:center;">
                            <span style="font-size:10.5px;color:#34d399;background:rgba(52,211,153,0.15);padding:2px 8px;border-radius:99px;font-weight:700;">
                                Aktif
                            </span>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        if (btnOpen) btnOpen.addEventListener('click', openModal);
        if (btnClose) btnClose.addEventListener('click', closeModal);
        if (btnRefresh) btnRefresh.addEventListener('click', fetchLeaderboard);

        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeModal();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && modal.classList.contains('active')) {
                closeModal();
            }
        });

        // Game kelompok membangun tombol "Panel Guru" (#bTeacher) di pojok kanan atas setelah engine siap.
        // Begitu tombol itu ada, HUD guru turun ke bawahnya dan menyediakan pintasan untuk membukanya,
        // supaya guru tetap bisa menekan "Mulai Permainan" dan murid tidak tertahan di lobi.
        const hudBar = document.getElementById('hostGameHudBar');
        const btnGamePanel = document.getElementById('btnHostOpenGamePanel');
        let panelChecks = 0;
        const panelWatcher = setInterval(function () {
            const gameTeacherBtn = document.getElementById('bTeacher');
            if (gameTeacherBtn) {
                clearInterval(panelWatcher);
                if (hudBar) hudBar.classList.add('below-game-hud');
                if (btnGamePanel) {
                    btnGamePanel.hidden = false;
                    btnGamePanel.addEventListener('click', function () { gameTeacherBtn.click(); });
                }
            } else if (++panelChecks > 60) {
                clearInterval(panelWatcher);
            }
        }, 250);

        // Initial badge count
        setTimeout(fetchLeaderboard, 800);
    })();
</script>
@endif
