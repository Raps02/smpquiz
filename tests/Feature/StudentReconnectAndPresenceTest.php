<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use App\Services\PeekService;
use App\Support\PlayerCookie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Revisi setelah uji coba di lab komputer:
 * 1. PIN dimasukkan bersamaan dari satu IP (NAT lab) tidak kena 429.
 * 2. Guru melihat status online/offline murid.
 * 3. Murid yang pernah masuk bisa masuk kembali (Back / tutup browser), murid baru tetap ditolak saat terkunci.
 * 4. Murid sah tidak "terlempar" ke beranda (refresh dengan token lama / sesi kehilangan participant_id).
 */
class StudentReconnectAndPresenceTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected GameSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'guru']);
        $this->session = GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Lab Komputer',
            'room_code' => '246810',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'waiting',
            'is_locked' => false,
            'questions_data' => [[
                'pertanyaan' => '1 + 1 = ?',
                'pilihan' => [
                    ['kode' => 'A', 'teks' => '2', 'benar' => true],
                    ['kode' => 'B', 'teks' => '3', 'benar' => false],
                ],
                'jawaban' => 0,
            ]],
        ]);
    }

    private function register(string $name): TestResponse
    {
        return $this->postJson(route('game.register_player', $this->session->room_code), [
            'student_name' => $name,
            'avatar' => 'avatar_cowo_1',
        ]);
    }

    private function lockAndStart(): void
    {
        $this->session->update(['status' => 'playing', 'is_locked' => true]);
    }

    public function test_many_browsers_behind_one_ip_can_enter_pin_without_429(): void
    {
        // 30 komputer lab (IP publik sama, browser/sesi berbeda) memasukkan PIN bersamaan.
        for ($i = 0; $i < 30; $i++) {
            $this->flushSession();
            $response = $this->post(route('game.join'), ['pin' => $this->session->room_code]);
            $this->assertNotSame(429, $response->status(), "Request ke-{$i} terkena 429");
            $response->assertRedirect(route('game.waiting', ['room_code' => $this->session->room_code]));
        }
    }

    public function test_teacher_sees_online_then_offline_after_student_leaves(): void
    {
        $id = $this->register('Rani Putri')->assertOk()->json('data.id');

        $online = $this->actingAs($this->teacher)
            ->getJson(route('session.participants', ['room_code' => $this->session->room_code]))
            ->assertOk();
        $this->assertTrue($online->json('data.0.online'));
        $this->assertSame(1, $online->json('online_count'));

        auth()->logout();
        $this->withSession(['participant_id' => $id, 'room_code' => $this->session->room_code])
            ->get(route('game.leave', ['room_code' => $this->session->room_code]))
            ->assertRedirect(route('landing'));

        $offline = $this->actingAs($this->teacher)
            ->getJson(route('session.participants', ['room_code' => $this->session->room_code]))
            ->assertOk();
        $this->assertFalse($offline->json('data.0.online'));
        $this->assertSame(0, $offline->json('online_count'));
        // Nama murid tetap tercatat (tidak hilang), hanya statusnya offline.
        $this->assertSame(1, $offline->json('count'));
    }

    public function test_presence_heartbeat_and_leaving_signal(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Bima',
            'avatar' => 'avatar_cowo_1',
            'score' => 0,
        ]);
        $session = ['participant_id' => $participant->id, 'room_code' => $this->session->room_code];

        $this->withSession($session)->getJson(route('game.presence', $this->session->room_code))
            ->assertOk()->assertJson(['success' => true, 'registered' => true]);
        $this->assertTrue(PeekService::isOnline($this->session, $participant->id));

        // Sinyal keluar halaman: masih dianggap online selama masa tenggang singkat.
        $this->withSession($session)->post(route('game.presence', $this->session->room_code), ['state' => 'leaving'])
            ->assertOk();
        $lastSeen = PeekService::lastSeen($this->session, $participant->id);
        $this->assertLessThan(time(), $lastSeen);
        $this->assertTrue(PeekService::isOnline($this->session, $participant->id));
    }

    public function test_student_who_lost_browser_session_rejoins_locked_room_with_same_name(): void
    {
        $id = $this->register('Dimas Arya')->assertOk()->json('data.id');
        $this->lockAndStart();

        // Browser ditutup / komputer lain: sesi & cookie hilang, heartbeat sudah kedaluwarsa (offline).
        $this->flushSession();
        Cache::flush();

        // Memasukkan PIN ruangan terkunci tetap sampai ke form nama.
        $this->post(route('game.join'), ['pin' => $this->session->room_code])
            ->assertRedirect(route('game.waiting', ['room_code' => $this->session->room_code]));
        $this->get(route('game.waiting', ['room_code' => $this->session->room_code]))
            ->assertOk()->assertSee('Masuk kembali ke kuis');

        // Nama yang sama → melanjutkan peserta lama (skor/progres tetap), bukan peserta baru.
        $this->register('Dimas Arya')->assertOk()->assertJsonPath('data.id', $id);
        $this->assertSame(1, SessionParticipant::where('game_session_id', $this->session->id)->count());

        $this->get(route('game.play', ['room_code' => $this->session->room_code]))->assertOk();
    }

    public function test_late_student_with_new_name_is_still_rejected_when_locked(): void
    {
        $this->register('Dimas Arya')->assertOk();
        $this->lockAndStart();
        $this->flushSession();

        $this->register('Anak Telat')
            ->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertSame(1, SessionParticipant::where('game_session_id', $this->session->id)->count());
    }

    public function test_finished_student_cannot_reclaim_name(): void
    {
        $id = $this->register('Sari Dewi')->assertOk()->json('data.id');
        SessionParticipant::whereKey($id)->update(['finished_at' => now()]);
        $this->lockAndStart();
        $this->flushSession();
        Cache::flush();

        $this->register('Sari Dewi')->assertStatus(422);
    }

    public function test_backup_cookie_restores_participant_when_session_lost(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Fajar',
            'avatar' => 'avatar_cowo_1',
            'score' => 300,
        ]);
        $this->lockAndStart();

        // Sesi PHP kosong (tertimpa request bersamaan / kedaluwarsa), cookie cadangan masih ada.
        $response = $this->withCookie(PlayerCookie::NAME, json_encode(['p' => $participant->id, 'r' => $this->session->room_code]))
            ->get(route('game.play', ['room_code' => $this->session->room_code]));

        $response->assertOk();
        $response->assertSessionHas('participant_id', $participant->id);
        $this->assertSame(1, SessionParticipant::where('game_session_id', $this->session->id)->count());
    }

    public function test_refreshing_game_page_with_used_token_keeps_registered_student_in_game(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Gilang',
            'avatar' => 'avatar_cowo_1',
            'score' => 0,
        ]);
        $this->lockAndStart();
        $session = ['participant_id' => $participant->id, 'room_code' => $this->session->room_code];

        $url = route('game.play', ['room_code' => $this->session->room_code, '_t' => 'tok_refresh_1']);
        $this->withSession($session)->get($url)->assertOk();
        // Refresh (F5) / game memuat ulang halaman dengan token yang sama: tetap di permainan.
        $this->withSession($session)->get($url)->assertOk();
    }

    public function test_back_button_resumes_game_instead_of_leaving_for_registered_student(): void
    {
        $participant = SessionParticipant::create([
            'game_session_id' => $this->session->id,
            'student_name' => 'Hana',
            'avatar' => 'avatar_cewe_1',
            'score' => 0,
        ]);
        $this->lockAndStart();

        $page = $this->withSession(['participant_id' => $participant->id, 'room_code' => $this->session->room_code])
            ->get(route('game.play', ['room_code' => $this->session->room_code]))
            ->assertOk();

        $page->assertDontSee('var resumeUrl = null;', false);
        $page->assertSee('\/game\/'.$this->session->room_code.'\/waiting', false);
        // Heartbeat online/offline ikut dimuat di halaman permainan murid.
        $page->assertSee('\/game\/'.$this->session->room_code.'\/presence', false);
    }

    public function test_stale_participant_from_another_room_is_not_carried_into_new_room(): void
    {
        $oldRoom = GameSession::create([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kelas Sebelumnya',
            'room_code' => '135790',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'playing',
            'is_locked' => true,
        ]);
        $old = SessionParticipant::create([
            'game_session_id' => $oldRoom->id,
            'student_name' => 'Murid Kelas Lain',
            'avatar' => 'avatar_cowo_1',
            'score' => 0,
        ]);

        $response = $this->withSession(['participant_id' => $old->id, 'room_code' => $oldRoom->room_code])
            ->post(route('game.join'), ['pin' => $this->session->room_code]);

        $response->assertRedirect(route('game.waiting', ['room_code' => $this->session->room_code]));
        $response->assertSessionMissing('participant_id');
        $this->get(route('game.waiting', ['room_code' => $this->session->room_code]))
            ->assertOk()
            ->assertDontSee('Murid Kelas Lain');
    }
}
