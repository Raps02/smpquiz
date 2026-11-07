<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sekolah hanya memakai kelas per jenjang (7, 8, 9), bukan rombel 7A, 7B, 8A, ...
 *
 * - Membuat kelas "7", "8", "9" bila belum ada.
 * - Sesi lama berlabel rombel (mis. "7A", "7 B", "8-C") dipindah ke jenjangnya ("7", "8").
 * - Kelas rombel lama dihapus (riwayat sesinya sudah dipindah, jadi tidak ada yang hilang).
 *
 * Tidak bisa dibalik: pembedaan 7A/7B pada riwayat lama memang sengaja digabung.
 */
return new class extends Migration
{
    private const LEVEL_DESCRIPTIONS = [7 => 'Kelas VII', 8 => 'Kelas VIII', 9 => 'Kelas IX'];

    /** "7A", "7 B", "8-C", "9ab" → 7 / 8 / 9; selain itu null. */
    private function levelOf(?string $name): ?int
    {
        if ($name === null || ! preg_match('/^\s*([789])\s*-?\s*[A-Za-z]{1,2}\s*$/', $name, $m)) {
            return null;
        }

        return (int) $m[1];
    }

    public function up(): void
    {
        if (! Schema::hasTable('classrooms') || ! Schema::hasTable('game_sessions')) {
            return;
        }

        DB::transaction(function () {
            $now = now();
            foreach (self::LEVEL_DESCRIPTIONS as $level => $description) {
                if (! DB::table('classrooms')->where('name', (string) $level)->exists()) {
                    DB::table('classrooms')->insert([
                        'name' => (string) $level,
                        'level' => $level,
                        'description' => $description,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // Sesi lama: label rombel → jenjang (termasuk kelas yang dulu diketik manual).
            $labels = DB::table('game_sessions')->whereNotNull('class_name')->distinct()->pluck('class_name');
            foreach ($labels as $label) {
                $level = $this->levelOf($label);
                if ($level !== null) {
                    DB::table('game_sessions')->where('class_name', $label)->update(['class_name' => (string) $level]);
                }
            }

            // Kelas rombel lama dihapus.
            $old = DB::table('classrooms')->pluck('name', 'id');
            foreach ($old as $id => $name) {
                if ($this->levelOf($name) !== null) {
                    DB::table('classrooms')->where('id', $id)->delete();
                }
            }
        });
    }

    public function down(): void
    {
        // Sengaja tidak dibalik: tidak ada data untuk memisahkan kembali 7A/7B.
    }
};
