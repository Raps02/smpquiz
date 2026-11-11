<?php

namespace App\Support;

use App\Models\SessionParticipant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Cookie cadangan identitas murid di sebuah ruangan.
 *
 * Sesi PHP murid bisa kehilangan `participant_id` (mis. dua request bersamaan saling menimpa
 * file sesi, atau browser ditutup lalu dibuka lagi). Cookie ini (dienkripsi otomatis oleh
 * Laravel, jadi tidak bisa dipalsukan) dipakai untuk memulihkan murid ke ruangan yang sama
 * tanpa harus mendaftar ulang. Dihapus saat murid menekan Keluar / Selesai / dikeluarkan guru.
 */
class PlayerCookie
{
    public const NAME = 'qm_player';

    /** Cukup untuk satu hari sekolah. */
    public const MINUTES = 60 * 8;

    public static function remember(SessionParticipant $participant, string $roomCode): void
    {
        Cookie::queue(self::NAME, json_encode(['p' => (int) $participant->id, 'r' => $roomCode]), self::MINUTES, null, null, null, true, false, 'lax');
    }

    public static function forget(): void
    {
        Cookie::queue(Cookie::forget(self::NAME));
    }

    /**
     * @return array{p: int, r: string}|null
     */
    public static function read(Request $request): ?array
    {
        $raw = $request->cookie(self::NAME);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || empty($data['p']) || empty($data['r'])) {
            return null;
        }

        return ['p' => (int) $data['p'], 'r' => (string) $data['r']];
    }
}
