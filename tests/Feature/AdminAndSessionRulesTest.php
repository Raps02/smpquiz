<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndSessionRulesTest extends TestCase
{
    use RefreshDatabase;

    /** Sesi wajib memakai paket soal milik guru yang berisi soal. */
    private function makeQuiz(User $owner, string $title): Quiz
    {
        $quiz = Quiz::create(['user_id' => $owner->id, 'title' => $title, 'subject' => 'matematika']);
        \App\Models\Question::create([
            'quiz_id' => $quiz->id, 'question' => '2 + 2 = ?', 'correct_answer' => 'A',
            'options' => [['kode' => 'A', 'teks' => '4'], ['kode' => 'B', 'teks' => '5']],
        ]);

        return $quiz;
    }

    public function test_teacher_can_only_have_one_active_session(): void
    {
        $teacher = User::factory()->create([
            'role' => 'guru',
        ]);

        $this->actingAs($teacher);
        $this->makeQuiz($teacher, 'Kuis Matematika Sesi 1');
        $this->makeQuiz($teacher, 'Kuis Matematika Sesi 2');

        // 1. Sesi pertama berhasil dibuat
        $response1 = $this->post(route('session.store'), [
            'quiz_title' => 'Kuis Matematika Sesi 1',
            'session_type' => 'kuis',
            'mode' => 'individu',
        ]);

        $response1->assertRedirect();
        $this->assertDatabaseHas('game_sessions', [
            'user_id' => $teacher->id,
            'quiz_title' => 'Kuis Matematika Sesi 1',
            'status' => 'waiting',
        ]);

        // 2. Percobaan membuat sesi kedua saat sesi pertama masih aktif (waiting) ditolak
        $response2 = $this->post(route('session.store'), [
            'quiz_title' => 'Kuis Matematika Sesi 2',
            'session_type' => 'kuis',
            'mode' => 'individu',
        ]);

        $response2->assertSessionHas('warning');
        // Pastikan hanya 1 sesi yang tersimpan
        $this->assertEquals(1, GameSession::where('user_id', $teacher->id)->count());
    }

    public function test_admin_can_create_multiple_active_sessions(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);
        $this->makeQuiz($admin, 'Admin Sesi 1');
        $this->makeQuiz($admin, 'Admin Sesi 2');

        $this->post(route('session.store'), [
            'quiz_title' => 'Admin Sesi 1',
            'session_type' => 'kuis',
            'mode' => 'individu',
        ]);

        $this->post(route('session.store'), [
            'quiz_title' => 'Admin Sesi 2',
            'session_type' => 'kuis',
            'mode' => 'individu',
        ]);

        $this->assertEquals(2, GameSession::where('user_id', $admin->id)->count());
    }

    public function test_non_admin_cannot_access_admin_panel(): void
    {
        $teacher = User::factory()->create([
            'role' => 'guru',
        ]);

        $this->actingAs($teacher);

        $responseSubjects = $this->get(route('admin.subjects.index'));
        $responseSubjects->assertRedirect(route('dashboard'));

        $responseUsers = $this->get(route('admin.users.index'));
        $responseUsers->assertRedirect(route('dashboard'));
    }

    public function test_admin_can_crud_subjects(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        // Halaman index bisa diakses
        $response = $this->get(route('admin.subjects.index'));
        $response->assertStatus(200);

        // Tambah mata pelajaran
        $postResponse = $this->post(route('admin.subjects.store'), [
            'name' => 'Fisika Terapan',
            'code' => 'FIS',
            'description' => 'Mata pelajaran percobaan laboratorium',
        ]);

        $postResponse->assertRedirect(route('admin.subjects.index'));
        $this->assertDatabaseHas('subjects', [
            'name' => 'Fisika Terapan',
            'code' => 'FIS',
        ]);

        $subject = Subject::where('name', 'Fisika Terapan')->first();

        // Update mata pelajaran
        $putResponse = $this->put(route('admin.subjects.update', $subject), [
            'name' => 'Fisika Modern',
            'code' => 'FISM',
            'description' => 'Deskripsi baru',
        ]);

        $putResponse->assertRedirect(route('admin.subjects.index'));
        $this->assertDatabaseHas('subjects', [
            'name' => 'Fisika Modern',
        ]);

        // Hapus mata pelajaran
        $deleteResponse = $this->delete(route('admin.subjects.destroy', $subject));
        $deleteResponse->assertRedirect(route('admin.subjects.index'));
        $this->assertDatabaseMissing('subjects', [
            'name' => 'Fisika Modern',
        ]);
    }

    public function test_admin_can_crud_users_and_delete_safely_reassigns_data(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        // Tambah akun guru baru
        $storeResponse = $this->post(route('admin.users.store'), [
            'name' => 'Guru Baru SMP',
            'email' => 'gurubaru@smpip.sch.id',
            'role' => 'guru',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $storeResponse->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'gurubaru@smpip.sch.id',
        ]);

        $guru = User::where('email', 'gurubaru@smpip.sch.id')->first();

        // Buat kuis atas nama guru ini
        $quiz = Quiz::create([
            'user_id' => $guru->id,
            'title' => 'Kuis Biologi Sel',
            'subject' => 'IPA',
        ]);

        // Hapus akun guru
        $deleteResponse = $this->delete(route('admin.users.destroy', $guru));
        $deleteResponse->assertRedirect(route('admin.users.index'));

        // Guru terhapus
        $this->assertDatabaseMissing('users', [
            'id' => $guru->id,
        ]);

        // Kuis tidak terhapus dan dialihkan kepemilikannya ke Admin
        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'user_id' => $admin->id,
        ]);
    }

    public function test_session_history_is_scoped_per_user_account(): void
    {
        $teacherA = User::factory()->create(['role' => 'guru']);
        $teacherB = User::factory()->create(['role' => 'guru']);

        GameSession::create([
            'room_code' => '111111',
            'user_id' => $teacherA->id,
            'quiz_title' => 'Sesi Guru A',
            'mode' => 'individu',
            'status' => 'finished',
        ]);

        GameSession::create([
            'room_code' => '222222',
            'user_id' => $teacherB->id,
            'quiz_title' => 'Sesi Guru B',
            'mode' => 'individu',
            'status' => 'finished',
        ]);

        // Guru A melihat sessions index
        $this->actingAs($teacherA);
        $responseA = $this->get(route('sessions.index'));
        $responseA->assertSee('Sesi Guru A');
        $responseA->assertDontSee('Sesi Guru B');

        // Guru B melihat sessions index
        $this->actingAs($teacherB);
        $responseB = $this->get(route('sessions.index'));
        $responseB->assertSee('Sesi Guru B');
        $responseB->assertDontSee('Sesi Guru A');
    }

    public function test_session_without_own_quiz_is_rejected_and_never_uses_demo_questions(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        // Tanpa paket soal → ditolak (dulu: diam-diam memakai soal contoh bawaan)
        $this->actingAs($teacher)->post(route('session.store'), [
            'quiz_title' => 'Matematika Dasar Kelas 7 - Bilangan Bulat', 'session_type' => 'kuis', 'mode' => 'individu',
        ])->assertSessionHas('error');
        $this->assertSame(0, GameSession::count());

        // Paket kosong → ditolak
        Quiz::create(['user_id' => $teacher->id, 'title' => 'Paket kosong', 'subject' => 'ipa']);
        $this->actingAs($teacher)->post(route('session.store'), [
            'quiz_title' => 'Paket kosong', 'session_type' => 'kuis', 'mode' => 'individu',
        ])->assertSessionHas('error');
        $this->assertSame(0, GameSession::count());

        // Form tidak lagi menawarkan paket contoh
        $this->actingAs($teacher)->get('/dashboard')->assertOk()->assertDontSee('Contoh: Matematika Kelas 7', false);

        // Sesi asli lama tanpa soal tidak diisi soal demo
        $session = GameSession::create([
            'user_id' => $teacher->id, 'quiz_title' => 'Lama', 'room_code' => '555111',
            'session_type' => 'game', 'game_key' => 'block_blast', 'mode' => 'individu', 'status' => 'playing', 'settings' => [],
        ]);
        $this->assertSame([], app(\App\Http\Controllers\StudentGameController::class)->resolveQuestions($session));
    }
}
