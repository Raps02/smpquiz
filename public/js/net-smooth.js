/*
 * NetSmooth — interpolasi berbuffer untuk posisi pemain lain (whisper Reverb).
 *
 * Masalah: pesan posisi tiba tidak rata (bergumpal lewat Cloudflare Tunnel / beban Reverb).
 * Kalau posisi terakhir langsung dikejar, karakter tampak berhenti lalu meloncat.
 *
 * Cara kerja: setiap pesan membawa jam pengirim `t` (ms). Untuk tiap pemain disimpan
 * beberapa sampel terakhir; posisi digambar DELAY ms "di belakang" waktu sekarang,
 * di antara dua sampel yang mengapitnya. Selisih jam pengirim ↔ penerima diperkirakan
 * dari jeda tercepat yang pernah teramati, jadi gumpalan pesan tetap diputar dengan tempo aslinya.
 *
 * Pemakaian:
 *   const sm = NetSmooth.create();
 *   sm.push(id, x, y, t);                    // saat pesan tiba (t = jam pengirim, ms)
 *   const p = sm.sample(id);                  // tiap frame → {x, y, moving} | null
 *   sm.remove(id);
 *
 * Debug (default mati): tambahkan ?netdebug=1 di URL → tiap 5 detik console mencatat
 * interval antar-pesan (rata-rata, p95, maks) dan jumlah pesan per detik.
 */
(function () {
    'use strict';
    if (window.NetSmooth) return;

    const DEBUG = /[?&]netdebug=1\b/.test(location.search);
    const now = () => Date.now();

    /* ---------- statistik debug ---------- */
    const dbg = { gaps: [], count: 0, since: now(), last: new Map() };
    function noteArrival(id) {
        if (!DEBUG) return;
        const t = performance.now();
        const prev = dbg.last.get(id);
        if (prev !== undefined) dbg.gaps.push(t - prev);
        dbg.last.set(id, t);
        dbg.count++;
    }
    if (DEBUG) {
        setInterval(() => {
            const g = dbg.gaps.slice().sort((a, b) => a - b);
            const secs = (now() - dbg.since) / 1000;
            if (g.length) {
                const avg = g.reduce((a, b) => a + b, 0) / g.length;
                const p95 = g[Math.min(g.length - 1, Math.floor(g.length * 0.95))];
                console.info(`[netdebug] ${(dbg.count / secs).toFixed(1)} pesan/dtk · ${dbg.last.size} pemain · interval rata2 ${avg.toFixed(0)} ms · p95 ${p95.toFixed(0)} ms · maks ${g[g.length - 1].toFixed(0)} ms`);
            } else {
                console.info('[netdebug] belum ada pesan posisi');
            }
            dbg.gaps = []; dbg.count = 0; dbg.since = now();
        }, 5000);
        console.info('[netdebug] aktif: interval pesan posisi dicatat tiap 5 detik');
    }

    function create(opts = {}) {
        const DELAY = opts.delay ?? 110;       // jeda minimum (ms) di belakang waktu sekarang
        const MAX_DELAY = opts.maxDelay ?? 450; // jeda maksimum saat jaringan sangat tersendat
        const SNAP = opts.snap ?? 160;         // jarak (px dunia) yang dianggap teleport
        const EXTRA = opts.extrapolate ?? 60;  // tebak maju maks. sekian ms bila sampel berikutnya telat
        const MAX_HOLD = opts.maxHold ?? 150;  // lalu kembali ke titik terakhir dalam sekian ms
        const tracks = new Map();

        function push(id, x, y, t) {
            id = String(id);
            x = Number(x); y = Number(y);
            if (!Number.isFinite(x) || !Number.isFinite(y)) return;
            const arrived = now();
            const sent = Number.isFinite(Number(t)) && Number(t) > 0 ? Number(t) : arrived;
            noteArrival(id);
            let tr = tracks.get(id);
            if (!tr) {
                tr = { s: [], offset: arrived - sent, jit: 0 };
                tracks.set(id, tr);
            }
            const last = tr.s[tr.s.length - 1];
            if (last && sent <= last.t) return;               // pesan lama/terbalik → buang
            // Perkiraan selisih jam: jeda tercepat, merayap naik pelan agar ikut drift jam.
            tr.offset = Math.min(tr.offset + 0.5, arrived - sent);
            // Seberapa telat pesan ini dibanding pesan tercepat → jeda putar menyesuaikan (turun pelan bila jaringan membaik).
            tr.jit = Math.max(arrived - sent - tr.offset, tr.jit - 1);
            if (last && Math.hypot(x - last.x, y - last.y) > SNAP) tr.s = [];   // teleport → jangan diinterpolasi
            tr.s.push({ x, y, t: sent });
            if (tr.s.length > 30) tr.s.splice(0, tr.s.length - 30);
        }

        function sample(id) {
            const tr = tracks.get(String(id));
            if (!tr || !tr.s.length) return null;
            const s = tr.s;
            const delay = Math.min(MAX_DELAY, Math.max(DELAY, tr.jit + 60));
            const rt = now() - tr.offset - delay;              // waktu putar dalam jam pengirim
            if (rt <= s[0].t) return { x: s[0].x, y: s[0].y, moving: false };
            for (let i = s.length - 1; i > 0; i--) {
                const a = s[i - 1], b = s[i];
                if (rt >= a.t && rt <= b.t) {
                    const k = b.t > a.t ? (rt - a.t) / (b.t - a.t) : 1;
                    // buang sampel yang sudah lewat jauh
                    if (i > 2) s.splice(0, i - 2);
                    return { x: a.x + (b.x - a.x) * k, y: a.y + (b.y - a.y) * k, moving: Math.hypot(b.x - a.x, b.y - a.y) > 0.5 };
                }
            }
            // Lebih baru dari sampel terakhir: lanjutkan arah gerak sebentar, lalu berhenti.
            const b = s[s.length - 1], a = s[s.length - 2];
            if (a && b.t > a.t) {
                // Tebak maju maks. EXTRA ms, lalu kembali halus ke titik terakhir (pemain mungkin sudah berhenti).
                const over = rt - b.t;
                const vx = (b.x - a.x) / (b.t - a.t), vy = (b.y - a.y) / (b.t - a.t);
                const fade = over <= EXTRA ? 1 : Math.max(0, 1 - (over - EXTRA) / MAX_HOLD);
                const e = Math.min(over, EXTRA) * fade;
                return { x: b.x + vx * e, y: b.y + vy * e, moving: fade > 0 && Math.hypot(vx, vy) > 0.0005 };
            }
            return { x: b.x, y: b.y, moving: false };
        }

        return {
            push, sample,
            has: (id) => tracks.has(String(id)),
            remove: (id) => tracks.delete(String(id)),
            clear: () => tracks.clear(),
        };
    }

    window.NetSmooth = { create, debug: DEBUG };
})();
