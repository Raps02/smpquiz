<?php

namespace App\Services;

use App\Models\GameSession;
use Illuminate\Support\Facades\Cache;

/**
 * Layar Monitor Guru untuk game solo: heartbeat online murid & fitur "Intip 1 Siswa".
 *
 * Semua data bersifat sementara dan disimpan di cache (bukan database):
 * - heartbeat murid (online / terakhir aktif),
 * - target intip (murid yang sedang dilihat guru) — kedaluwarsa sendiri bila guru menutup monitor,
 * - frame layar terakhir dari murid yang diintip.
 */
class PeekService
{
    /** Murid dianggap online bila heartbeat terakhir < N detik. */
    public const ONLINE_WINDOW_SECONDS = 15;

    /** Catatan "terakhir aktif" disimpan cukup lama agar guru tahu kapan murid terakhir online. */
    public const HEARTBEAT_TTL_SECONDS = 4 * 3600;

    /** Target intip hidup selama guru masih menarik frame (diperpanjang setiap polling). */
    public const TARGET_TTL_SECONDS = 12;

    public const FRAME_TTL_SECONDS = 20;

    /** Batas ukuran data URL frame (≈ 350 KB). */
    public const MAX_FRAME_BYTES = 350_000;

    private static function key(GameSession $session, string $suffix): string
    {
        return 'peek:'.$session->id.':'.$suffix;
    }

    public static function heartbeat(GameSession $session, int $participantId): void
    {
        Cache::put(self::key($session, 'hb:'.$participantId), time(), self::HEARTBEAT_TTL_SECONDS);
    }

    /**
     * Heartbeat hemat tulis: hanya menyimpan bila catatan terakhir sudah lebih dari 3 detik.
     * Dipanggil middleware pada setiap request murid ke ruangannya (polling status, jawab soal, dll).
     */
    public static function touch(GameSession $session, int $participantId): void
    {
        $last = self::lastSeen($session, $participantId);
        if ($last === null || (time() - $last) >= 3) {
            self::heartbeat($session, $participantId);
        }
    }

    /**
     * Murid meninggalkan halaman (tab ditutup / pindah halaman). Dianggap offline beberapa detik
     * kemudian, kecuali halaman berikutnya di ruangan yang sama segera mengirim heartbeat lagi
     * (mis. pindah dari ruang tunggu ke arena permainan).
     */
    public static function markLeaving(GameSession $session, int $participantId, int $graceSeconds = 6): void
    {
        $ts = time() - max(0, self::ONLINE_WINDOW_SECONDS - $graceSeconds);
        Cache::put(self::key($session, 'hb:'.$participantId), $ts, self::HEARTBEAT_TTL_SECONDS);
    }

    /** Murid keluar dengan sengaja (tombol Keluar / Selesai): langsung offline. */
    public static function markOffline(GameSession $session, int $participantId): void
    {
        self::markLeaving($session, $participantId, -1);
    }

    public static function lastSeen(GameSession $session, int $participantId): ?int
    {
        $ts = Cache::get(self::key($session, 'hb:'.$participantId));

        return $ts ? (int) $ts : null;
    }

    public static function isOnline(GameSession $session, int $participantId): bool
    {
        $ts = self::lastSeen($session, $participantId);

        return $ts !== null && (time() - $ts) <= self::ONLINE_WINDOW_SECONDS;
    }

    public static function setTarget(GameSession $session, ?int $participantId): void
    {
        if ($participantId === null) {
            Cache::forget(self::key($session, 'target'));

            return;
        }

        Cache::put(self::key($session, 'target'), $participantId, self::TARGET_TTL_SECONDS);
    }

    public static function target(GameSession $session): ?int
    {
        $id = Cache::get(self::key($session, 'target'));

        return $id ? (int) $id : null;
    }

    /** Perpanjang masa hidup target selama guru masih membuka panel intip. */
    public static function touchTarget(GameSession $session): void
    {
        $id = self::target($session);
        if ($id !== null) {
            Cache::put(self::key($session, 'target'), $id, self::TARGET_TTL_SECONDS);
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function storeFrame(GameSession $session, int $participantId, ?string $image, array $meta): void
    {
        // Nomor urut: monitor guru cukup menanyakan "ada frame setelah nomor N?" sehingga
        // frame yang sama tidak dikirim ulang (tayangan lebih lancar, data lebih hemat).
        $previous = self::frame($session, $participantId);
        Cache::put(self::key($session, 'frame:'.$participantId), [
            'image' => $image,
            'meta' => $meta,
            'at' => time(),
            'seq' => (int) ($previous['seq'] ?? 0) + 1,
        ], self::FRAME_TTL_SECONDS);
    }

    /**
     * @return array{image: ?string, meta: array<string, mixed>, at: int, seq?: int}|null
     */
    public static function frame(GameSession $session, int $participantId): ?array
    {
        $frame = Cache::get(self::key($session, 'frame:'.$participantId));

        return is_array($frame) ? $frame : null;
    }

    /**
     * Validasi data URL JPEG/PNG/WebP dari klien. Mengembalikan null bila tidak valid.
     */
    public static function sanitizeImage(?string $image): ?string
    {
        if (! is_string($image) || $image === '' || strlen($image) > self::MAX_FRAME_BYTES) {
            return null;
        }

        if (! preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $image)) {
            return null;
        }

        return $image;
    }
}
