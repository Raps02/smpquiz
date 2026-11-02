<?php

declare(strict_types=1);

namespace App\Services\Games\GuessPic;

use InvalidArgumentException;

/**
 * Logika game "Tebak Gambar RPG" untuk 2 pemain (framework-free, mudah dites).
 *
 * Aturan:
 *  - Dua murid menjelajah dunia berisi beberapa peta (desa, hutan, pantai, rumah) yang terhubung pintu/gerbang.
 *    Posisi diatur SERVER (klien hanya mengusulkan arah). NPC tersebar acak di seluruh dunia.
 *  - Menabrak NPC yang belum terpecahkan memulai "tebakan": gambar NPC itu tertutup kotak-kotak
 *    (grid 8x5) dan terbuka satu kotak tiap reveal_interval detik, urutan acak per pemain.
 *  - Jawab benar -> poin = max(10, 100 - 2 x kotak_terbuka), NPC jadi milik pemain itu.
 *    Jawab salah -> terkunci guess_lock detik (mencegah menebak asal-asalan).
 *  - Semua NPC terpecahkan -> game selesai, skor tertinggi menang.
 *
 * Keamanan: state ini hanya hidup di server. publicState() TIDAK memuat jawaban, id gambar, atau
 * urutan kotak. Browser hanya menerima daftar indeks kotak yang sudah terbuka; byte gambar tiap
 * kotak diminta terpisah dan dicek lewat canViewTile().
 *
 * State berupa array murni (JSON-friendly). Waktu dikirim sebagai parameter ($now) agar bisa diuji.
 */
final class GuessPicEngine
{
    public const COLS = 8;

    public const ROWS = 5;

    public const TILES = 40;

    public const REVEAL_INTERVAL = 1.0;   // detik per kotak

    public const MOVE_COOLDOWN = 0.11;    // detik minimal antar langkah

    public const GUESS_LOCK = 3.0;        // detik terkunci setelah tebakan salah

    public const MAX_POINTS = 100;

    public const MIN_POINTS = 10;

    public const POINTS_PER_TILE = 2;

    private const DIRS = ['up' => [0, -1], 'down' => [0, 1], 'left' => [-1, 0], 'right' => [1, 0]];

    private const BLOCK = ['T', '~', '#', '^', 'w', 'F', 'r', 't', 'b'];

    private const NPC_LOOKS = [
        ['name' => 'Penjaga pelabuhan', 'hair' => '#5A3418', 'shirt' => '#E24B4A', 'dir' => 'down'],
        ['name' => 'Petani', 'hair' => '#222222', 'shirt' => '#639922', 'dir' => 'right'],
        ['name' => 'Nelayan', 'hair' => '#E8742A', 'shirt' => '#7F77DD', 'dir' => 'up'],
        ['name' => 'Guru', 'hair' => '#8A8A8A', 'shirt' => '#378ADD', 'dir' => 'left'],
        ['name' => 'Pedagang', 'hair' => '#412402', 'shirt' => '#EF9F27', 'dir' => 'down'],
        ['name' => 'Penjaga toko', 'hair' => '#B5651D', 'shirt' => '#D4537E', 'dir' => 'down'],
        ['name' => 'Pemburu', 'hair' => '#3B2A1A', 'shirt' => '#5F5E5A', 'dir' => 'left'],
        ['name' => 'Anak desa', 'hair' => '#F2B632', 'shirt' => '#1D9E75', 'dir' => 'right'],
    ];

    /** Muat definisi dunia (peta, portal, tempat NPC) dari JSON. Format: lihat README / tools/build_world.py. */
    public static function loadWorld(?string $path = null): array
    {
        $path ??= __DIR__.'/maps/world.json';
        $raw = @file_get_contents($path);
        $world = $raw === false ? null : json_decode($raw, true);
        if (! is_array($world) || empty($world['maps'])) {
            throw new InvalidArgumentException('File dunia tidak ditemukan atau rusak: '.$path);
        }

        return $world;
    }

    /**
     * @param  array  $pictures  [['id'=>int,'answers'=>string[],'style'=>'pixel'|'smooth'],...] minimal 1
     * @param  array  $players  tepat 2: [['id'=>int,'name'=>string],...]
     * @param  array  $config  opsional: map, reveal_interval, guess_lock
     */
    public static function create(array $pictures, array $players, float $now, array $config = []): array
    {
        if (count($players) !== 2) {
            throw new InvalidArgumentException('Game ini membutuhkan tepat 2 pemain.');
        }
        if ($pictures === []) {
            throw new InvalidArgumentException('Minimal 1 gambar dibutuhkan.');
        }
        $world = $config['world'] ?? self::loadWorld();
        $maps = self::validateWorld($world);
        $startMap = (string) ($world['start_map'] ?? array_key_first($maps));
        if (! isset($maps[$startMap]) || count($maps[$startMap]['starts']) < 2) {
            throw new InvalidArgumentException('Peta awal harus punya 2 titik "starts".');
        }
        $starts = $maps[$startMap]['starts'];

        $ps = [];
        foreach ($players as $i => $p) {
            $id = (int) $p['id'];
            $ps[$id] = [
                'id' => $id, 'name' => (string) $p['name'], 'map' => $startMap,
                'x' => $starts[$i][0], 'y' => $starts[$i][1], 'dir' => 'down',
                'score' => 0, 'last_move' => 0.0, 'encounter' => null,
            ];
        }
        if (count($ps) !== 2) {
            throw new InvalidArgumentException('ID pemain harus unik.');
        }

        $pics = [];
        foreach ($pictures as $pic) {
            $answers = array_values(array_filter(array_map([self::class, 'normalize'], $pic['answers'] ?? []), fn ($a) => $a !== ''));
            if ($answers === []) {
                throw new InvalidArgumentException("Gambar #{$pic['id']} belum punya jawaban.");
            }
            $pics[(int) $pic['id']] = ['id' => (int) $pic['id'], 'answers' => $answers, 'style' => ($pic['style'] ?? 'smooth') === 'pixel' ? 'pixel' : 'smooth'];
        }
        $picIds = array_keys($pics);
        shuffle($picIds);
        $spots = [];
        foreach ($maps as $mid => $m) {
            foreach ($m['npc_spots'] as $sp) {
                $spots[] = [$mid, $sp[0], $sp[1]];
            }
        }
        shuffle($spots);
        $count = min(count($picIds), count($spots), count(self::NPC_LOOKS), (int) ($config['max_npcs'] ?? 99));
        if ($count < 1) {
            throw new InvalidArgumentException('Dunia ini tidak punya tempat NPC.');
        }

        $npcs = [];
        for ($i = 0; $i < $count; $i++) {
            $look = self::NPC_LOOKS[$i];
            $npcs[$i + 1] = ['id' => $i + 1, 'map' => $spots[$i][0], 'x' => $spots[$i][1], 'y' => $spots[$i][2],
                'picture_id' => $picIds[$i], 'name' => $look['name'], 'hair' => $look['hair'],
                'shirt' => $look['shirt'], 'dir' => $look['dir'], 'solved_by' => null];
        }

        return [
            'version' => 2,
            'status' => 'playing',
            'started_at' => $now,
            'maps' => $maps,
            'reveal_interval' => (float) ($config['reveal_interval'] ?? self::REVEAL_INTERVAL),
            'guess_lock' => (float) ($config['guess_lock'] ?? self::GUESS_LOCK),
            'players' => $ps,
            'npcs' => $npcs,
            'pictures' => $pics,
            'winner' => null,
        ];
    }

    /** Periksa dunia: baris peta sama panjang, portal menunjuk tile yang boleh diinjak, tempat NPC tidak terblokir. */
    private static function validateWorld(array $world): array
    {
        $maps = [];
        foreach ($world['maps'] as $m) {
            $id = (string) ($m['id'] ?? '');
            $rows = array_values($m['rows'] ?? []);
            if ($id === '' || $rows === [] || isset($maps[$id])) {
                throw new InvalidArgumentException("Peta tidak valid atau id ganda: '$id'.");
            }
            $w = strlen($rows[0]);
            foreach ($rows as $y => $row) {
                if (strlen($row) !== $w) {
                    throw new InvalidArgumentException("Peta '$id': baris $y panjangnya berbeda.");
                }
            }
            $maps[$id] = [
                'id' => $id, 'name' => (string) ($m['name'] ?? $id), 'w' => $w, 'h' => count($rows), 'rows' => $rows,
                'portals' => array_values($m['portals'] ?? []), 'npc_spots' => array_values($m['npc_spots'] ?? []),
                'starts' => array_values($m['starts'] ?? []),
            ];
        }
        foreach ($maps as $id => $m) {
            foreach ($m['portals'] as $pt) {
                $to = $maps[$pt['to'] ?? ''] ?? null;
                if ($to === null || ! self::walkableIn($to, (int) $pt['tx'], (int) $pt['ty'])) {
                    throw new InvalidArgumentException("Peta '$id': portal ke ({$pt['x']},{$pt['y']}) menuju tile yang tidak bisa diinjak.");
                }
            }
            foreach (array_merge($m['npc_spots'], $m['starts']) as $sp) {
                if (! self::walkableIn($m, (int) $sp[0], (int) $sp[1])) {
                    throw new InvalidArgumentException("Peta '$id': titik ({$sp[0]},{$sp[1]}) berada di tile terblokir.");
                }
            }
        }

        return $maps;
    }

    public static function move(array &$state, int $pid, string $dir, float $now): array
    {
        if ($err = self::guardPlayer($state, $pid)) {
            return $err;
        }
        if (! isset(self::DIRS[$dir])) {
            return self::fail('Arah tidak valid.');
        }
        $p = &$state['players'][$pid];
        if ($p['encounter'] !== null) {
            return self::fail('Selesaikan atau tinggalkan tebakan dulu.');
        }
        if ($now - $p['last_move'] < self::MOVE_COOLDOWN) {
            return self::fail('Terlalu cepat.', 429);
        }
        $p['dir'] = $dir;
        [$dx, $dy] = self::DIRS[$dir];
        $nx = $p['x'] + $dx;
        $ny = $p['y'] + $dy;

        $map = $state['maps'][$p['map']];
        $npc = self::npcAt($state, $p['map'], $nx, $ny);
        if ($npc !== null) {
            if ($npc['solved_by'] !== null) {
                return ['ok' => true, 'event' => 'blocked'];
            }
            $order = range(0, self::TILES - 1);
            shuffle($order);
            $p['encounter'] = ['npc' => $npc['id'], 'started_at' => $now, 'order' => $order, 'locked_until' => 0.0];
            $p['last_move'] = $now;

            return ['ok' => true, 'event' => 'encounter', 'npc' => $npc['id']];
        }
        if (! self::walkableIn($map, $nx, $ny) || self::playerAt($state, $p['map'], $nx, $ny, $pid) !== null) {
            return ['ok' => true, 'event' => 'blocked'];
        }

        // pintu / gerbang: melangkah ke tile portal memindahkan pemain ke peta lain
        foreach ($map['portals'] as $pt) {
            if ((int) $pt['x'] === $nx && (int) $pt['y'] === $ny) {
                $tx = (int) $pt['tx'];
                $ty = (int) $pt['ty'];
                if (self::playerAt($state, $pt['to'], $tx, $ty, $pid) !== null || self::npcAt($state, $pt['to'], $tx, $ty) !== null) {
                    return ['ok' => true, 'event' => 'blocked'];   // titik tiba sedang ditempati
                }
                $p['map'] = (string) $pt['to'];
                $p['x'] = $tx;
                $p['y'] = $ty;
                $p['dir'] = (string) ($pt['dir'] ?? $dir);
                $p['last_move'] = $now;

                return ['ok' => true, 'event' => 'portal', 'map' => $p['map']];
            }
        }
        $p['x'] = $nx;
        $p['y'] = $ny;
        $p['last_move'] = $now;

        return ['ok' => true, 'event' => 'moved'];
    }

    public static function leave(array &$state, int $pid): array
    {
        if ($err = self::guardPlayer($state, $pid)) {
            return $err;
        }
        $state['players'][$pid]['encounter'] = null;

        return ['ok' => true];
    }

    public static function guess(array &$state, int $pid, string $text, float $now): array
    {
        if ($err = self::guardPlayer($state, $pid)) {
            return $err;
        }
        $p = &$state['players'][$pid];
        $enc = $p['encounter'];
        if ($enc === null) {
            return self::fail('Kamu sedang tidak menebak gambar apa pun.');
        }
        $npc = &$state['npcs'][$enc['npc']];
        if ($npc['solved_by'] !== null) {
            $p['encounter'] = null;

            return self::fail('NPC ini sudah dipecahkan.');
        }
        if ($now < $enc['locked_until']) {
            return self::fail('Tunggu '.(int) ceil($enc['locked_until'] - $now).' detik sebelum menebak lagi.', 429, ['retry_after' => round($enc['locked_until'] - $now, 2)]);
        }
        $guess = self::normalize($text);
        if ($guess === '') {
            return self::fail('Ketik tebakanmu dulu.');
        }

        $revealed = self::revealedCount($state, $enc, $now);
        if (self::matches($guess, $state['pictures'][$npc['picture_id']]['answers'])) {
            $points = max(self::MIN_POINTS, self::MAX_POINTS - self::POINTS_PER_TILE * $revealed);
            $p['score'] += $points;
            $npc['solved_by'] = $pid;
            foreach ($state['players'] as $oid => &$other) {
                if ($other['encounter'] !== null && $other['encounter']['npc'] === $npc['id']) {
                    $other['encounter'] = null;
                }
            }
            unset($other);
            $allSolved = ! array_filter($state['npcs'], fn ($n) => $n['solved_by'] === null);
            if ($allSolved) {
                $state['status'] = 'finished';
                $state['winner'] = self::winner($state);
            }

            return ['ok' => true, 'correct' => true, 'points' => $points, 'npc' => $npc['id'], 'finished' => $allSolved];
        }
        $p['encounter']['locked_until'] = $now + $state['guess_lock'];

        return ['ok' => true, 'correct' => false, 'retry_after' => $state['guess_lock']];
    }

    /** Boleh melihat kotak $idx dari NPC $npcId? (dipakai endpoint pengirim gambar kotak) */
    public static function canViewTile(array $state, int $pid, int $npcId, int $idx, float $now): bool
    {
        if (! isset($state['players'][$pid]) || $idx < 0 || $idx >= self::TILES || ! isset($state['npcs'][$npcId])) {
            return false;
        }
        $npc = $state['npcs'][$npcId];
        if ($npc['solved_by'] !== null) {
            return true; // sudah terpecahkan: gambar boleh dilihat penuh
        }
        $enc = $state['players'][$pid]['encounter'];
        if ($enc === null || $enc['npc'] !== $npcId) {
            return false;
        }

        return in_array($idx, self::revealedIndices($state, $enc, $now), true);
    }

    public static function pictureIdForNpc(array $state, int $npcId): ?int
    {
        return $state['npcs'][$npcId]['picture_id'] ?? null;
    }

    /**
     * State aman untuk browser pemain $viewerId.
     * $knownMapId: id peta yang SUDAH disimpan klien; kalau sama dengan peta sekarang, baris peta tidak dikirim ulang.
     */
    public static function publicState(array $state, int $viewerId, float $now, ?string $knownMapId = null): array
    {
        if (! isset($state['players'][$viewerId])) {
            throw new InvalidArgumentException('Bukan peserta game ini.');
        }
        $me = $state['players'][$viewerId];
        $mapId = $me['map'];
        $m = $state['maps'][$mapId];

        $players = [];
        foreach ($state['players'] as $id => $p) {
            $players[] = ['id' => $id, 'name' => $p['name'], 'map' => $p['map'], 'x' => $p['x'], 'y' => $p['y'], 'dir' => $p['dir'],
                'score' => $p['score'], 'busy' => $p['encounter'] !== null, 'you' => $id === $viewerId];
        }

        $npcs = [];
        $areas = [];
        foreach ($state['maps'] as $id => $mp) {
            $areas[$id] = ['id' => $id, 'name' => $mp['name'], 'unsolved' => 0, 'total' => 0];
        }
        $solved = 0;
        foreach ($state['npcs'] as $n) {
            $areas[$n['map']]['total']++;
            if ($n['solved_by'] === null) {
                $areas[$n['map']]['unsolved']++;
            } else {
                $solved++;
            }
            if ($n['map'] === $mapId) {
                $npcs[] = ['id' => $n['id'], 'x' => $n['x'], 'y' => $n['y'], 'name' => $n['name'], 'hair' => $n['hair'],
                    'shirt' => $n['shirt'], 'dir' => $n['dir'], 'solved_by' => $n['solved_by']];
            }
        }

        $encounter = null;
        $enc = $me['encounter'];
        if ($enc !== null && $state['status'] === 'playing') {
            $count = self::revealedCount($state, $enc, $now);
            $npc = $state['npcs'][$enc['npc']];
            $encounter = [
                'npc' => $enc['npc'],
                'npc_name' => $npc['name'],
                'style' => $state['pictures'][$npc['picture_id']]['style'],
                'revealed' => self::revealedIndices($state, $enc, $now),
                'total' => self::TILES, 'cols' => self::COLS, 'rows' => self::ROWS,
                'points_now' => max(self::MIN_POINTS, self::MAX_POINTS - self::POINTS_PER_TILE * $count),
                'locked_for' => max(0.0, round($enc['locked_until'] - $now, 2)),
            ];
        }

        return [
            'now' => $now,
            'status' => $state['status'],
            'winner' => $state['winner'],
            'map' => ['id' => $mapId, 'name' => $m['name'], 'w' => $m['w'], 'h' => $m['h'],
                'rows' => $knownMapId === $mapId ? null : $m['rows']],
            'players' => $players,
            'npcs' => $npcs,
            'areas' => array_values($areas),
            'npc_total' => count($state['npcs']),
            'npc_solved' => $solved,
            'encounter' => $encounter,
            'tiles' => ['cols' => self::COLS, 'rows' => self::ROWS],
        ];
    }

    // ------------------------------------------------------------------ internal

    /** Samakan huruf besar/kecil, spasi, dan tanda baca. */
    public static function normalize(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = preg_replace('/[^\p{L}\p{N}\s]/u', '', $s) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    }

    /** Cocok persis, atau salah ketik 1 huruf untuk kata >= 5 huruf. */
    private static function matches(string $guess, array $answers): bool
    {
        foreach ($answers as $a) {
            if ($guess === $a) {
                return true;
            }
            if (mb_strlen($a) >= 5 && strlen($a) === mb_strlen($a) && strlen($guess) === mb_strlen($guess) && levenshtein($guess, $a) <= 1) {
                return true;
            }
        }

        return false;
    }

    private static function revealedCount(array $state, array $enc, float $now): int
    {
        $n = (int) floor(max(0.0, $now - $enc['started_at']) / $state['reveal_interval']);

        return min(self::TILES, $n);
    }

    /** @return int[] */
    private static function revealedIndices(array $state, array $enc, float $now): array
    {
        $idx = array_slice($enc['order'], 0, self::revealedCount($state, $enc, $now));
        sort($idx);

        return $idx;
    }

    private static function winner(array $state): int
    {
        $best = null;
        $tie = false;
        foreach ($state['players'] as $id => $p) {
            if ($best === null || $p['score'] > $state['players'][$best]['score']) {
                $best = $id;
                $tie = false;
            } elseif ($p['score'] === $state['players'][$best]['score']) {
                $tie = true;
            }
        }

        return $tie ? 0 : (int) $best; // 0 = seri
    }

    private static function walkableIn(array $map, int $x, int $y): bool
    {
        if ($x < 0 || $y < 0 || $x >= $map['w'] || $y >= $map['h']) {
            return false;
        }

        return ! in_array($map['rows'][$y][$x], self::BLOCK, true);
    }

    private static function npcAt(array $state, string $mapId, int $x, int $y): ?array
    {
        foreach ($state['npcs'] as $n) {
            if ($n['map'] === $mapId && $n['x'] === $x && $n['y'] === $y) {
                return $n;
            }
        }

        return null;
    }

    private static function playerAt(array $state, string $mapId, int $x, int $y, int $exceptId): ?int
    {
        foreach ($state['players'] as $id => $p) {
            if ($id !== $exceptId && $p['map'] === $mapId && $p['x'] === $x && $p['y'] === $y) {
                return (int) $id;
            }
        }

        return null;
    }

    private static function guardPlayer(array $state, int $pid): ?array
    {
        if (! isset($state['players'][$pid])) {
            return self::fail('Kamu bukan peserta game ini.', 403);
        }
        if ($state['status'] !== 'playing') {
            return self::fail('Game sudah selesai.');
        }

        return null;
    }

    private static function fail(string $message, int $code = 422, array $extra = []): array
    {
        return ['ok' => false, 'error' => $message, 'code' => $code] + $extra;
    }
}
