<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\EducationalDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubRoomFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EducationalDataSeeder::class);
        $this->teacher = User::where('role', 'guru')->first() ?? User::factory()->create(['role' => 'guru']);

        $subject = Subject::firstOrCreate(['name' => 'Matematika - Kelas 7']);
        if (! $this->teacher->subjects()->where('subjects.id', $subject->id)->exists()) {
            $this->teacher->subjects()->attach($subject->id, ['status' => 'approved']);
        }
    }

    /**
     * Test Guru dapat membuat sesi dengan fitur Sub-Rooms aktif (misal 3 arena).
     */
    public function test_can_create_session_with_sub_rooms_enabled(): void
    {
        // Bersihkan sesi aktif lama milik guru agar lolos validasi maksimal 1 sesi aktif
        GameSession::where('user_id', $this->teacher->id)->delete();

        $quiz = Quiz::first();

        $response = $this->actingAs($this->teacher)->post(route('session.store'), [
            'quiz_id' => $quiz?->id,
            'quiz_title' => $quiz?->title ?? 'Kuis Matematika SMP',
            'session_type' => 'game',
            'game_key' => 'rpg_sekolah',
            'mode' => 'individu',
            'sub_rooms_count' => 3,
        ]);

        $response->assertStatus(302);

        $session = GameSession::latest()->first();
        $this->assertNotNull($session);
        $this->assertTrue($session->settings['sub_rooms_enabled'] ?? false);
        $this->assertSame(3, $session->settings['sub_rooms_count'] ?? 0);
    }

    /**
     * Test siswa otomatis terbagi secara seimbang ke arena (sub-rooms).
     */
    public function test_auto_balances_students_into_sub_rooms(): void
    {
        $session = GameSession::create([
            'room_code' => '999888',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Sub-Room Test',
            'session_type' => 'game',
            'game_key' => 'rpg_sekolah',
            'mode' => 'individu',
            'status' => 'waiting',
            'settings' => [
                'sub_rooms_enabled' => true,
                'sub_rooms_count' => 3,
                'sudden_death' => ['is_active' => false, 'status' => 'idle'],
            ],
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $res = $this->postJson(route('game.register_player', ['room_code' => $session->room_code]), [
                'student_name' => "Siswa {$i}",
                'avatar' => 'avatar_cowo_1',
            ]);
            $res->assertStatus(200);
        }

        $arena1Count = SessionParticipant::where('game_session_id', $session->id)->where('arena_id', 1)->count();
        $arena2Count = SessionParticipant::where('game_session_id', $session->id)->where('arena_id', 2)->count();
        $arena3Count = SessionParticipant::where('game_session_id', $session->id)->where('arena_id', 3)->count();

        $this->assertSame(2, $arena1Count);
        $this->assertSame(2, $arena2Count);
        $this->assertSame(2, $arena3Count);
    }

    /**
     * Test tie-breaker otomatis berdasarkan waktu respons terkecil ketika nilai sama.
     */
    public function test_tie_breaker_orders_by_score_desc_then_total_time_asc(): void
    {
        $session = GameSession::create([
            'room_code' => '777666',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Tie Breaker',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'playing',
            'settings' => [
                'sub_rooms_enabled' => true,
                'sub_rooms_count' => 3,
                'sudden_death' => ['is_active' => false, 'status' => 'idle'],
            ],
        ]);

        // Siswa A: Skor 100, Waktu Jawab 4.2 detik (Lebih Cepat)
        $studentA = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Siswa Kilat',
            'arena_id' => 1,
            'score' => 100,
            'total_time' => 4.20,
        ]);

        // Siswa B: Skor 100, Waktu Jawab 9.8 detik (Lebih Lambat)
        $studentB = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Siswa Santai',
            'arena_id' => 2,
            'score' => 100,
            'total_time' => 9.80,
        ]);

        $response = $this->actingAs($this->teacher)->getJson(route('session.participants', ['room_code' => $session->room_code]));
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertSame($studentA->id, $data[0]['id'], 'Siswa dengan waktu lebih cepat harus berada di peringkat 1');
        $this->assertSame($studentB->id, $data[1]['id']);
        $this->assertTrue($response->json('has_top_tie'), 'Top tie harus terdeteksi');
    }

    /**
     * Test Guru dapat memicu Sudden Death dan murid pertama yang menjawab benar menjadi pemenang.
     */
    public function test_sudden_death_battle_trigger_and_resolution(): void
    {
        $session = GameSession::create([
            'room_code' => '555444',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Sudden Death',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'playing',
            'settings' => [
                'sub_rooms_enabled' => true,
                'sub_rooms_count' => 2,
                'sudden_death' => ['is_active' => false, 'status' => 'idle'],
            ],
        ]);

        $candidate1 = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Finalis 1',
            'arena_id' => 1,
            'score' => 100,
            'total_time' => 5.0,
        ]);

        $candidate2 = SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Finalis 2',
            'arena_id' => 2,
            'score' => 100,
            'total_time' => 5.0,
        ]);

        // Guru memicu Sudden Death
        $triggerRes = $this->actingAs($this->teacher)->postJson(route('session.sudden_death.trigger', ['room_code' => $session->room_code]));
        $triggerRes->assertStatus(200);
        $this->assertTrue($triggerRes->json('sudden_death.is_active'));

        // Finalis 1 submit jawaban benar pada Sudden Death
        $submitRes = $this->withSession(['participant_id' => $candidate1->id, 'student_name' => $candidate1->student_name])
            ->postJson(route('game.submit_task', ['room_code' => $session->room_code]), [
                'task_id' => 'q_sudden_death',
                'is_correct' => true,
                'points' => 100,
                'time_taken' => 2.5,
            ]);

        $submitRes->assertStatus(200);
        $this->assertSame('finished', $submitRes->json('sudden_death.status'));
        $this->assertSame($candidate1->id, $submitRes->json('sudden_death.winner_id'));

        // Cek database
        $session->refresh();
        $this->assertSame($candidate1->id, $session->settings['sudden_death']['winner_id'] ?? null);
    }

    /**
     * Test semua tipe game dengan sub-rooms / arena aktif dapat diakses di lobby dan play.
     */
    public function test_all_game_types_with_sub_rooms_can_be_accessed(): void
    {
        $gameKeys = [
            'taman_bermain',
            'rpg_sekolah',
            'labirin',
            'block_blast',
            'balap_lari',
            'lantai_runtuh',
            'tower_jump',
            'ular_tangga',
            'arena',
            'kelompok_labirin',
            'rebut',
            'kata',
            'estafet',
            'tarik_tambang',
            'balap_perahu',
            'benteng_kuis',
        ];

        foreach ($gameKeys as $key) {
            $session = GameSession::create([
                'room_code' => (string) random_int(100000, 999999),
                'user_id' => $this->teacher->id,
                'quiz_title' => "Kuis {$key}",
                'session_type' => 'game',
                'game_key' => $key,
                'mode' => in_array($key, ['arena', 'kelompok_labirin', 'rebut', 'kata', 'estafet', 'tarik_tambang', 'balap_perahu', 'benteng_kuis']) ? 'pvp_kelompok' : 'individu',
                'status' => 'playing',
                'settings' => [
                    'sub_rooms_enabled' => true,
                    'sub_rooms_count' => 3,
                ],
            ]);

            // Test akses lobby
            $lobbyRes = $this->actingAs($this->teacher)->get(route('session.lobby', ['room_code' => $session->room_code]));
            $lobbyRes->assertStatus(200);

            // Test akses play sebagai host
            $playRes = $this->actingAs($this->teacher)->get(route('game.play', ['room_code' => $session->room_code]));
            $playRes->assertStatus(200);
        }
    }

    /**
     * Test Guru dapat melakukan auto-balance sub-arena dari dalam lobby berdasarkan jumlah murid terhubung.
     */
    public function test_teacher_can_balance_arenas_automatically_based_on_lobby_students(): void
    {
        $session = GameSession::create([
            'room_code' => '888777',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Auto Arena Lobby',
            'session_type' => 'game',
            'game_key' => 'rpg_sekolah',
            'mode' => 'individu',
            'status' => 'waiting',
            'settings' => [
                'sub_rooms_enabled' => false,
                'sub_rooms_count' => 1,
                'auto_arena' => true,
            ],
        ]);

        // Tambah 25 murid ke lobby
        for ($i = 1; $i <= 25; $i++) {
            SessionParticipant::create([
                'game_session_id' => $session->id,
                'student_name' => "Murid {$i}",
                'arena_id' => 1,
            ]);
        }

        // 25 murid: 8 murid per arena -> ceil(25 / 8) = 4 arena, dibagi otomatis saat kuis dimulai.
        $this->actingAs($this->teacher)->post(route('session.start', ['room_code' => $session->room_code]))->assertRedirect();

        $settings = $session->fresh()->settings;
        $this->assertTrue((bool) $settings['sub_rooms_enabled']);
        $this->assertSame(4, (int) $settings['sub_rooms_count']);

        $counts = collect(range(1, 4))->map(fn ($a) => SessionParticipant::where('game_session_id', $session->id)->where('arena_id', $a)->count())->all();
        $this->assertSame([7, 6, 6, 6], $counts);
    }

    /**
     * Sub-arena tidak bisa lagi diatur manual oleh guru: endpoint dihapus, dan setelan manual
     * lama di sesi (auto_arena = false) diabaikan; saat mulai tetap dihitung otomatis.
     */
    public function test_arena_count_is_always_automatic_and_cannot_be_set_manually(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('session.arenas.balance'));

        $session = GameSession::create([
            'room_code' => '666555',
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Setelan Lama',
            'session_type' => 'game',
            'game_key' => 'balap_lari',
            'mode' => 'individu',
            'status' => 'waiting',
            'settings' => ['sub_rooms_enabled' => true, 'sub_rooms_count' => 3, 'auto_arena' => false],
        ]);
        for ($i = 1; $i <= 10; $i++) {
            SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => "Murid {$i}", 'arena_id' => 1]);
        }

        $this->actingAs($this->teacher)->post(route('session.start', ['room_code' => $session->room_code]))->assertRedirect();

        // 10 murid -> 2 arena (5 + 5), bukan 3 arena dari setelan manual lama.
        $this->assertSame(2, (int) $session->fresh()->settings['sub_rooms_count']);
        $this->assertSame(5, SessionParticipant::where('game_session_id', $session->id)->where('arena_id', 1)->count());
        $this->assertSame(5, SessionParticipant::where('game_session_id', $session->id)->where('arena_id', 2)->count());
    }
}
