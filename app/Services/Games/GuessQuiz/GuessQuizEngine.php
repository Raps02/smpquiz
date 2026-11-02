<?php

declare(strict_types=1);

namespace App\Services\Games\GuessQuiz;

use InvalidArgumentException;

/**
 * Logika game "Tebak Angka + Kuis" (framework-free, mudah dites).
 *
 * Aturan:
 *  - 2 pemain, masing-masing punya angka rahasia 1-100. Bergiliran menebak angka lawan.
 *    Tebakan salah -> server menjawab "terlalu kecil/besar" dan rentang angka menyempit.
 *  - SETIAP 20 DETIK sebuah soal kuis muncul (jadwal dihitung server dari started_at,
 *    jadi kedua pemain selalu melihat soal yang sama di detik yang sama).
 *    Soal terbuka ANSWER_WINDOW detik. Jawab benar -> +poin dan HINT_SIZE angka
 *    (yang pasti bukan angka rahasia lawan) dicoret dari papanmu.
 *  - Soal tidak memblokir tebakan: kedua hal berjalan paralel.
 *
 * Semua state berupa array murni (JSON-friendly) supaya gampang disimpan di kolom JSON.
 * Waktu selalu dikirim sebagai parameter ($now, detik float) supaya bisa diuji.
 */
final class GuessQuizEngine
{
    public const MIN = 1;

    public const MAX = 100;

    public const QUESTION_INTERVAL = 20;  // detik antar soal

    public const ANSWER_WINDOW = 10;      // detik soal tetap terbuka

    public const HINT_SIZE = 5;           // angka yang dicoret untuk jawaban benar

    public const CORRECT_POINTS = 10;

    public const BOT_GUESS_DELAY = 2.5;

    public const BOT_ANSWER_DELAY = 3.0;

    public const BOT_ACCURACY = 0.55;

    /**
     * @param  array  $questions  [['id'=>int,'body'=>string,'options'=>[['id'=>int,'body'=>string,'is_correct'=>bool],...]],...]
     * @param  array  $players  tepat 2: [['id'=>int,'name'=>string,'is_bot'=>bool],...]; pemain pertama jalan duluan
     * @param  array  $config  opsional: interval, answer_window
     */
    public static function create(array $questions, array $players, float $now, array $config = []): array
    {
        if (count($players) !== 2) {
            throw new InvalidArgumentException('Game ini membutuhkan tepat 2 pemain.');
        }
        if ($questions === []) {
            throw new InvalidArgumentException('Kuis harus punya minimal 1 soal.');
        }

        $interval = (int) ($config['interval'] ?? self::QUESTION_INTERVAL);
        $window = (int) ($config['answer_window'] ?? self::ANSWER_WINDOW);
        if ($interval < 2 || $window < 1 || $window > $interval) {
            throw new InvalidArgumentException('Konfigurasi interval/answer_window tidak valid.');
        }

        $qs = [];
        foreach ($questions as $q) {
            $opts = [];
            foreach ($q['options'] ?? [] as $o) {
                $opts[] = ['id' => (int) $o['id'], 'body' => (string) $o['body'], 'is_correct' => (bool) ($o['is_correct'] ?? false)];
            }
            $correct = count(array_filter($opts, fn ($o) => $o['is_correct']));
            if (count($opts) < 2 || $correct !== 1) {
                throw new InvalidArgumentException("Soal #{$q['id']} harus punya minimal 2 pilihan dan tepat 1 jawaban benar.");
            }
            $qs[] = ['id' => (int) $q['id'], 'body' => (string) $q['body'], 'options' => $opts];
        }
        shuffle($qs);

        $ps = [];
        $knowledge = [];
        $sharedSecret = random_int(self::MIN, self::MAX);
        foreach ($players as $p) {
            $id = (int) $p['id'];
            $ps[$id] = [
                'id' => $id,
                'name' => (string) $p['name'],
                'is_bot' => (bool) ($p['is_bot'] ?? false),
                'secret' => $sharedSecret,
                'score' => 0,
            ];
            $knowledge[$id] = ['min' => self::MIN, 'max' => self::MAX, 'eliminated' => []];
        }
        $ids = array_keys($ps);
        if (count($ids) !== 2) {
            throw new InvalidArgumentException('ID pemain harus unik.');
        }
        // siapa jalan duluan: default pemain pertama; controller PvP mengacak lewat $config['first']
        $first = isset($config['first']) ? (int) $config['first'] : $ids[0];
        if (! isset($ps[$first])) {
            throw new InvalidArgumentException('Pemain pertama tidak valid.');
        }

        return [
            'version' => 1,
            'status' => 'playing',
            'started_at' => $now,
            'interval' => $interval,
            'answer_window' => $window,
            'turn' => $first,
            'winner' => null,
            'bot_at' => $ps[$first]['is_bot'] ? $now + self::BOT_GUESS_DELAY : null,
            'players' => $ps,
            'knowledge' => $knowledge,   // knowledge[p] = apa yang p ketahui tentang angka lawan
            'history' => [],
            'questions' => $qs,
            'answers' => [],             // answers[slot][player_id] = ['option_id'=>..,'correct'=>..]
        ];
    }

    /** Jalankan hal-hal yang "jatuh tempo" (bot). Return true kalau state berubah. */
    public static function tick(array &$state, float $now): bool
    {
        if ($state['status'] !== 'playing') {
            return false;
        }
        $changed = false;

        $open = self::openSlot($state, $now);
        if ($open !== null) {
            $delay = min(self::BOT_ANSWER_DELAY, $state['answer_window'] / 2);
            foreach ($state['players'] as $id => $p) {
                if ($p['is_bot'] && ! isset($state['answers'][$open['slot']][$id]) && $now >= $open['opens_at'] + $delay) {
                    self::botAnswer($state, (int) $id, $open['slot']);
                    $changed = true;
                }
            }
        }

        $turn = $state['turn'];
        if ($state['players'][$turn]['is_bot'] && $state['bot_at'] !== null && $now >= $state['bot_at']) {
            $cands = self::candidates($state['knowledge'][$turn]);
            self::applyGuess($state, $turn, $cands[array_rand($cands)], $now);
            $changed = true;
        }

        return $changed;
    }

    public static function guess(array &$state, int $playerId, int $value, float $now): array
    {
        self::tick($state, $now);
        if ($state['status'] !== 'playing') {
            return self::fail('Game sudah selesai.');
        }
        if (! isset($state['players'][$playerId])) {
            return self::fail('Kamu bukan peserta game ini.', 403);
        }
        if ($state['turn'] !== $playerId) {
            return self::fail('Bukan giliranmu.');
        }
        if ($value < self::MIN || $value > self::MAX) {
            return self::fail('Angka harus antara '.self::MIN.' dan '.self::MAX.'.');
        }
        if (! in_array($value, self::candidates($state['knowledge'][$playerId]), true)) {
            return self::fail('Angka itu sudah dicoret.');
        }

        return ['ok' => true, 'outcome' => self::applyGuess($state, $playerId, $value, $now)];
    }

    public static function answer(array &$state, int $playerId, int $slot, int $optionId, float $now): array
    {
        self::tick($state, $now);
        if ($state['status'] !== 'playing') {
            return self::fail('Game sudah selesai.');
        }
        if (! isset($state['players'][$playerId])) {
            return self::fail('Kamu bukan peserta game ini.', 403);
        }
        $open = self::openSlot($state, $now);
        if ($open === null || $open['slot'] !== $slot) {
            return self::fail('Soal ini sudah ditutup.');
        }

        return self::applyAnswer($state, $playerId, $slot, $optionId);
    }

    /** Slot soal yang sedang terbuka (null kalau tidak ada). Soal pertama muncul di started_at + interval. */
    public static function openSlot(array $state, float $now): ?array
    {
        $elapsed = $now - $state['started_at'];
        if ($elapsed < 0) {
            return null;
        }
        $slot = (int) floor($elapsed / $state['interval']);
        if ($slot < 1) {
            return null;
        }
        $opensAt = $state['started_at'] + $slot * $state['interval'];
        if ($now - $opensAt >= $state['answer_window']) {
            return null;
        }

        return ['slot' => $slot, 'opens_at' => $opensAt, 'closes_at' => $opensAt + $state['answer_window']];
    }

    /** State aman untuk dikirim ke browser pemain $viewerId (tanpa jawaban benar / angka rahasia lawan). */
    public static function publicState(array $state, int $viewerId, float $now): array
    {
        if (! isset($state['players'][$viewerId])) {
            throw new InvalidArgumentException('Bukan peserta game ini.');
        }
        $oppId = self::opponentId($state, $viewerId);
        $me = $state['players'][$viewerId];
        $opp = $state['players'][$oppId];
        $k = $state['knowledge'][$viewerId];
        $ok = $state['knowledge'][$oppId];
        $finished = $state['status'] === 'finished';

        $question = null;
        $open = $finished ? null : self::openSlot($state, $now);
        if ($open !== null) {
            $q = self::questionForSlot($state, $open['slot']);
            $mine = $state['answers'][$open['slot']][$viewerId] ?? null;
            $question = [
                'slot' => $open['slot'],
                'body' => $q['body'],
                'options' => array_map(fn ($o) => ['id' => $o['id'], 'body' => $o['body']], $q['options']),
                'opens_at' => $open['opens_at'],
                'closes_at' => $open['closes_at'],
                'answered' => $mine === null ? null : ['option_id' => $mine['option_id'], 'correct' => $mine['correct']],
            ];
        }

        $review = null;
        $last = self::lastClosedSlot($state, $now);
        if ($last !== null) {
            $q = self::questionForSlot($state, $last);
            $mine = $state['answers'][$last][$viewerId] ?? null;
            $correctText = '';
            foreach ($q['options'] as $o) {
                if ($o['is_correct']) {
                    $correctText = $o['body'];
                }
            }
            $review = [
                'slot' => $last,
                'body' => $q['body'],
                'correct_text' => $correctText,
                'your_option_id' => $mine['option_id'] ?? null,
                'correct' => $mine['correct'] ?? null,
            ];
        }

        $elapsed = max(0.0, $now - $state['started_at']);
        $eliminated = array_values(array_unique($k['eliminated']));
        sort($eliminated);

        return [
            'now' => $now,
            'status' => $state['status'],
            'turn' => $state['turn'],
            'winner' => $state['winner'],
            'interval' => $state['interval'],
            'answer_window' => $state['answer_window'],
            'next_question_at' => $state['started_at'] + ((int) floor($elapsed / $state['interval']) + 1) * $state['interval'],
            'range' => ['min' => self::MIN, 'max' => self::MAX],
            'you' => ['id' => $me['id'], 'name' => $me['name'], 'score' => $me['score'], 'secret' => $me['secret']],
            'opponent' => [
                'id' => $opp['id'],
                'name' => $opp['name'],
                'is_bot' => $opp['is_bot'],
                'score' => $opp['score'],
                'secret' => $finished ? $opp['secret'] : null,
            ],
            'board' => [
                'min' => $k['min'],
                'max' => $k['max'],
                'eliminated' => $eliminated,
                'remaining' => count(self::candidates($k)),
            ],
            'opponent_knows' => ['min' => $ok['min'], 'max' => $ok['max'], 'remaining' => count(self::candidates($ok))],
            'history' => $state['history'],
            'question' => $question,
            'review' => $review,
        ];
    }

    // ------------------------------------------------------------------ internal

    private static function applyGuess(array &$state, int $playerId, int $value, float $now): string
    {
        $oppId = self::opponentId($state, $playerId);
        $secret = $state['players'][$oppId]['secret'];

        if ($value === $secret) {
            $outcome = 'correct';
            $state['status'] = 'finished';
            $state['winner'] = $playerId;
            $state['bot_at'] = null;
        } elseif ($value < $secret) {
            $outcome = 'higher';   // tebakan terlalu kecil (angka rahasia lebih besar)
        } else {
            $outcome = 'lower';    // tebakan terlalu besar (angka rahasia lebih kecil)
        }

        // Blacklist HANYA angka $value ini saja untuk KEDUA pemain (tidak mem-blacklist angka lain)
        if (! in_array($value, $state['knowledge'][$playerId]['eliminated'], true)) {
            $state['knowledge'][$playerId]['eliminated'][] = $value;
        }
        if (! in_array($value, $state['knowledge'][$oppId]['eliminated'], true)) {
            $state['knowledge'][$oppId]['eliminated'][] = $value;
        }

        $state['history'][] = ['player_id' => $playerId, 'value' => $value, 'result' => $outcome];

        if ($state['status'] === 'playing') {
            $state['turn'] = $oppId;
            $state['bot_at'] = $state['players'][$oppId]['is_bot'] ? $now + self::BOT_GUESS_DELAY : null;
        }

        return $outcome;
    }

    private static function applyAnswer(array &$state, int $playerId, int $slot, int $optionId): array
    {
        if (isset($state['answers'][$slot][$playerId])) {
            return self::fail('Kamu sudah menjawab soal ini.');
        }
        $q = self::questionForSlot($state, $slot);
        $chosen = null;
        foreach ($q['options'] as $o) {
            if ($o['id'] === $optionId) {
                $chosen = $o;
            }
        }
        if ($chosen === null) {
            return self::fail('Pilihan jawaban tidak valid.');
        }

        $correct = $chosen['is_correct'];
        $state['answers'][$slot][$playerId] = ['option_id' => $optionId, 'correct' => $correct];

        $hint = [];
        if ($correct) {
            $state['players'][$playerId]['score'] += self::CORRECT_POINTS;
            $hint = self::giveHint($state, $playerId);
        }

        return ['ok' => true, 'correct' => $correct, 'points' => $correct ? self::CORRECT_POINTS : 0, 'hint' => $hint];
    }

    private static function botAnswer(array &$state, int $botId, int $slot): void
    {
        $q = self::questionForSlot($state, $slot);
        $right = null;
        $wrong = [];
        foreach ($q['options'] as $o) {
            if ($o['is_correct']) {
                $right = $o['id'];
            } else {
                $wrong[] = $o['id'];
            }
        }
        $pick = (mt_rand() / mt_getrandmax() < self::BOT_ACCURACY) ? $right : $wrong[array_rand($wrong)];
        self::applyAnswer($state, $botId, $slot, $pick);
    }

    /** Coret HINT_SIZE angka acak yang PASTI bukan angka rahasia lawan. */
    private static function giveHint(array &$state, int $playerId): array
    {
        $oppId = self::opponentId($state, $playerId);
        $secret = $state['players'][$oppId]['secret'];
        $pool = array_values(array_filter(
            self::candidates($state['knowledge'][$playerId]),
            fn ($n) => $n !== $secret
        ));
        shuffle($pool);
        $picked = array_slice($pool, 0, self::HINT_SIZE);
        foreach ($picked as $n) {
            if (! in_array($n, $state['knowledge'][$playerId]['eliminated'], true)) {
                $state['knowledge'][$playerId]['eliminated'][] = $n;
            }
            if (! in_array($n, $state['knowledge'][$oppId]['eliminated'], true)) {
                $state['knowledge'][$oppId]['eliminated'][] = $n;
            }
        }
        sort($picked);

        return $picked;
    }

    private static function lastClosedSlot(array $state, float $now): ?int
    {
        $elapsed = $now - $state['started_at'];
        if ($elapsed < 0) {
            return null;
        }
        $n = (int) floor($elapsed / $state['interval']);
        $within = $elapsed - $n * $state['interval'];
        if ($n >= 1 && $within >= $state['answer_window']) {
            return $n;
        }

        return $n - 1 >= 1 ? $n - 1 : null;
    }

    private static function questionForSlot(array $state, int $slot): array
    {
        return $state['questions'][($slot - 1) % count($state['questions'])];
    }

    /** @return int[] angka yang masih mungkin (belum dicoret) */
    private static function candidates(array $k): array
    {
        $out = [];
        $elim = array_flip($k['eliminated']);
        for ($n = self::MIN; $n <= self::MAX; $n++) {
            if (! isset($elim[$n])) {
                $out[] = $n;
            }
        }

        return $out;
    }

    private static function opponentId(array $state, int $playerId): int
    {
        foreach ($state['players'] as $id => $_) {
            if ($id !== $playerId) {
                return (int) $id;
            }
        }
        throw new InvalidArgumentException('Lawan tidak ditemukan.');
    }

    private static function fail(string $message, int $code = 422): array
    {
        return ['ok' => false, 'error' => $message, 'code' => $code];
    }
}
