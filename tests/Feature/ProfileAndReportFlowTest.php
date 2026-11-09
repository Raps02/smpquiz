<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAndReportFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_settings_page(): void
    {
        $teacher = User::factory()->create([
            'name' => 'Budi Sudarsono, S.Pd.',
            'role' => 'guru',
        ]);

        $this->actingAs($teacher);

        $response = $this->get(route('settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Budi Sudarsono, S.Pd.');
        $response->assertSee('Informasi pribadi');
    }

    public function test_user_can_update_profile_and_upload_avatar(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->create([
            'name' => 'Guru Awal',
            'email' => 'guruawal@smpip.sch.id',
            'role' => 'guru',
        ]);

        $this->actingAs($teacher);

        $avatarFile = UploadedFile::fake()->image('guru-avatar.jpg', 300, 300);

        $response = $this->post(route('settings.profile.update'), [
            'name' => 'Guru Diperbarui, S.Pd.',
            'email' => 'gurubaru@smpip.sch.id',
            'avatar' => $avatarFile,
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');

        $teacher->refresh();
        $this->assertEquals('Guru Diperbarui, S.Pd.', $teacher->name);
        // Email tidak bisa diganti lewat formulir profil (wajib formulir ganti email + kata sandi)
        $this->assertEquals('guruawal@smpip.sch.id', $teacher->email);
        $this->assertNotNull($teacher->avatar);

        Storage::disk('public')->assertExists($teacher->avatar);
        $this->assertStringContainsString('storage/'.$teacher->avatar, $teacher->avatar_url);
    }

    public function test_user_can_delete_avatar_to_reset_to_default(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->create([
            'avatar' => 'avatars/sample.jpg',
            'role' => 'guru',
        ]);

        Storage::disk('public')->put('avatars/sample.jpg', 'fake-image-content');

        $this->actingAs($teacher);

        $response = $this->delete(route('settings.avatar.destroy'));

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');

        $teacher->refresh();
        $this->assertNull($teacher->avatar);
        $this->assertStringContainsString('ui-avatars.com', $teacher->avatar_url);
    }

    public function test_reports_page_displays_session_catalog_when_no_session_is_selected(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $this->actingAs($teacher);

        $sessionA = GameSession::create([
            'user_id' => $teacher->id,
            'quiz_title' => 'Evaluasi IPA Bab Sel Biologi',
            'room_code' => '112233',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'finished',
        ]);

        $sessionB = GameSession::create([
            'user_id' => $teacher->id,
            'quiz_title' => 'Kuis Matematika Geometri Ruang',
            'room_code' => '445566',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'playing',
        ]);

        $response = $this->get(route('reports.index'));

        $response->assertStatus(200);
        $response->assertSee('Laporan nilai');
        $response->assertSee('Evaluasi IPA Bab Sel Biologi');
        $response->assertSee('Kuis Matematika Geometri Ruang');
        $response->assertSee('Lihat nilai');
    }

    public function test_reports_page_displays_specific_session_score_when_session_id_is_selected(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $this->actingAs($teacher);

        $session = GameSession::create([
            'user_id' => $teacher->id,
            'quiz_title' => 'Kuis Fisika Gerak Lurus',
            'room_code' => '778899',
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'finished',
        ]);

        SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Ahmad Fadhil',
            'score' => 95,
        ]);

        SessionParticipant::create([
            'game_session_id' => $session->id,
            'student_name' => 'Bintang Pratama',
            'score' => 60,
        ]);

        $response = $this->get(route('reports.index', ['session_id' => $session->id]));

        $response->assertStatus(200);
        $response->assertSee('Kuis Fisika Gerak Lurus');
        $response->assertSee('778899');
        $response->assertSee('Ahmad Fadhil');
        $response->assertSee('Bintang Pratama');
        $response->assertSee('Tuntas');
        $response->assertSee('Remedial');
        $response->assertSee('Semua sesi');
    }
}
