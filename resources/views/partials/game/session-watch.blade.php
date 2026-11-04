{{--
    Pemantau sesi untuk HP murid di game yang belum punya pemantau sendiri.
    Cek status tiap 6 detik: guru menutup sesi -> tampilkan pemberitahuan; murid dikeluarkan -> ke beranda.
    Parameter: $roomCode, $isHost. Tidak aktif untuk guru dan mode demo (DEMO99).
--}}
@if(empty($isHost) && !empty($roomCode) && $roomCode !== 'DEMO99')
<div id="sessionWatchOverlay" role="dialog" aria-modal="true" aria-labelledby="sessionWatchTitle" style="display:none;position:fixed;inset:0;z-index:100001;background:rgba(2,6,23,.88);align-items:center;justify-content:center;padding:16px;font-family:system-ui,-apple-system,sans-serif;touch-action:pan-y">
    <div style="width:100%;max-width:360px;background:#0f172a;border:2px solid #f59e0b;border-radius:20px;padding:24px;text-align:center;color:#f8fafc">
        <div style="font-size:40px;line-height:1">🛑</div>
        <h3 id="sessionWatchTitle" style="margin:10px 0 6px;font-size:18px;font-weight:800">Sesi Permainan Ditutup</h3>
        <p style="font-size:13px;line-height:1.5;color:#cbd5e1;margin:0 0 16px">Guru telah menutup sesi ini. Nilaimu sudah tersimpan di rekap kelas.</p>
        <a href="{{ url('/') }}" style="display:inline-block;padding:10px 18px;border-radius:12px;background:#10b981;color:#04120c;font-weight:800;text-decoration:none">Kembali ke Beranda</a>
    </div>
</div>
<script>
    (function () {
        const room = @json((string) $roomCode);
        const home = @json(url('/'));
        const timer = setInterval(async function () {
            try {
                const res = await fetch(`/game/${encodeURIComponent(room)}/status`, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.status === 'kicked') {
                    clearInterval(timer);
                    window.location.href = home;
                } else if (data.status === 'finished') {
                    clearInterval(timer);
                    const overlay = document.getElementById('sessionWatchOverlay');
                    if (overlay) overlay.style.display = 'flex';
                }
            } catch (e) {}
        }, 6000);
    })();
</script>
@endif
