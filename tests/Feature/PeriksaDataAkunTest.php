<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Akun guru baru harus bersih: tidak mewarisi sesi/paket soal/notifikasi akun lama
 * yang id-nya kebetulan sama (data hasil impor atau akun dihapus langsung di database).
 */
class PeriksaDataAkunTest extends TestCase
{
    use RefreshDatabase;

    private function oldSession(int $userId): GameSession
    {
        $s = GameSession::create([
            'user_id' => $userId, 'quiz_title' => 'Sesi lama', 'room_code' => (string) random_int(100000, 999999),
            'session_type' => 'kuis', 'mode' => 'individu', 'status' => 'finished', 'settings' => [],
        ]);
        DB::table('game_sessions')->where('id', $s->id)->update(['created_at' => now()->subMonths(2)]);

        return $s;
    }

    public function test_new_account_that_reuses_an_old_id_is_cleaned_up(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Data lama milik akun id 50 yang sudah tidak ada (seperti hasil impor database).
        // SQLite: foreign key tidak bisa dimatikan di dalam transaksi tes → tunda pemeriksaannya
        // (transaksi tes di-rollback, jadi pemeriksaan tidak pernah dijalankan).
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA defer_foreign_keys = ON');
        } else {
            Schema::disableForeignKeyConstraints();
        }
        $orphan = $this->oldSession(50);
        if (DB::connection()->getDriverName() !== 'sqlite') {
            Schema::enableForeignKeyConstraints();
        }

        // Akun guru baru yang "mewarisi" sesi lama karena id-nya sama.
        $guru = User::factory()->create(['role' => 'guru']);
        $inherited = $this->oldSession($guru->id);
        $quiz = Quiz::create(['user_id' => $guru->id, 'title' => 'Paket lama', 'subject' => 'ipa']);
        DB::table('quizzes')->where('id', $quiz->id)->update(['created_at' => now()->subMonths(2)]);

        // Sesi milik guru yang dibuat SETELAH akunnya ada tidak boleh disentuh.
        $own = GameSession::create([
            'user_id' => $guru->id, 'quiz_title' => 'Sesi saya', 'room_code' => '777001',
            'session_type' => 'kuis', 'mode' => 'individu', 'status' => 'finished', 'settings' => [],
        ]);

        // Pemeriksaan saja: tidak mengubah apa pun
        $this->artisan('app:periksa-data-akun')->assertSuccessful();
        $this->assertSame($guru->id, $inherited->fresh()->user_id);

        $this->artisan('app:periksa-data-akun --perbaiki')->assertSuccessful();

        $this->assertSame($admin->id, $orphan->fresh()->user_id);
        $this->assertSame($admin->id, $inherited->fresh()->user_id);
        $this->assertSame($admin->id, $quiz->fresh()->user_id);
        $this->assertSame($guru->id, $own->fresh()->user_id);

        // Dasbor guru kini hanya berisi sesinya sendiri
        $this->actingAs($guru)->get('/dashboard')->assertOk()
            ->assertSee('Sesi saya')->assertDontSee('Sesi lama');
    }

    public function test_clean_database_reports_nothing_to_fix(): void
    {
        User::factory()->create(['role' => 'admin']);
        $this->artisan('app:periksa-data-akun')
            ->expectsOutputToContain('Bersih')
            ->assertSuccessful();
    }
}
