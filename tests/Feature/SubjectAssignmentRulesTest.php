<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectAssignmentRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_request_subject_and_admin_can_approve_or_reject(): void
    {
        $teacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Budi']);
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Sekolah']);
        $subject = Subject::create([
            'name' => 'Matematika Terapan',
            'code' => 'MTK',
        ]);

        // 1. Guru mengajukan mapel
        $this->actingAs($teacher);
        $reqResponse = $this->post(route('settings.subject.request'), [
            'subject_id' => $subject->id,
            'notes' => 'Mengajar Matematika Kelas 7',
        ]);

        $reqResponse->assertRedirect(route('settings.index'));
        $reqResponse->assertSessionHas('success');

        $this->assertDatabaseHas('subject_user', [
            'user_id' => $teacher->id,
            'subject_id' => $subject->id,
            'status' => 'pending',
            'notes' => 'Mengajar Matematika Kelas 7',
        ]);

        $this->assertEquals(0, $teacher->approvedSubjects()->count());
        $this->assertEquals(1, $teacher->pendingSubjects()->count());

        // 2. Admin melihat pengajuan di panel admin
        $this->actingAs($admin);
        $adminIndex = $this->get(route('admin.users.index'));
        $adminIndex->assertStatus(200);
        $adminIndex->assertSee('Matematika Terapan');
        $adminIndex->assertSee('Pak Budi');
        $adminIndex->assertSee('Setujui');

        // 3. Admin menyetujui pengajuan
        $approveResponse = $this->post(route('admin.subject_requests.approve', [$teacher->id, $subject->id]));
        $approveResponse->assertRedirect(route('admin.users.index'));
        $approveResponse->assertSessionHas('success');

        $this->assertDatabaseHas('subject_user', [
            'user_id' => $teacher->id,
            'subject_id' => $subject->id,
            'status' => 'approved',
        ]);

        $this->assertEquals(1, $teacher->fresh()->approvedSubjects()->count());
        $this->assertEquals(0, $teacher->fresh()->pendingSubjects()->count());

        // 4. Admin bisa menolak pengajuan
        $subject2 = Subject::create(['name' => 'Biologi Modern', 'code' => 'BIO']);
        $teacher->subjects()->attach($subject2->id, ['status' => 'pending']);

        $rejectResponse = $this->post(route('admin.subject_requests.reject', [$teacher->id, $subject2->id]));
        $rejectResponse->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('subject_user', [
            'user_id' => $teacher->id,
            'subject_id' => $subject2->id,
            'status' => 'rejected',
        ]);
        $this->assertEquals(1, $teacher->fresh()->approvedSubjects()->count());
    }

    public function test_admin_can_directly_assign_subjects_when_creating_or_updating_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $subjectA = Subject::create(['name' => 'Fisika']);
        $subjectB = Subject::create(['name' => 'Kimia']);

        // 1. Admin buat akun guru baru dan langsung menugaskan Fisika & Kimia
        $storeResponse = $this->post(route('admin.users.store'), [
            'name' => 'Guru Sains',
            'email' => 'gurusains@smpip.sch.id',
            'role' => 'guru',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'subject_ids' => [$subjectA->id, $subjectB->id],
        ]);

        $storeResponse->assertRedirect(route('admin.users.index'));

        $guru = User::where('email', 'gurusains@smpip.sch.id')->firstOrFail();
        $this->assertEquals(2, $guru->approvedSubjects()->count());
        $this->assertTrue($guru->approvedSubjects->contains($subjectA));
        $this->assertTrue($guru->approvedSubjects->contains($subjectB));

        // 2. Admin update akun guru dan ubah penugasan hanya ke Fisika
        $updateResponse = $this->put(route('admin.users.update', $guru->id), [
            'name' => 'Guru Sains Diperbarui',
            'email' => 'gurusains@smpip.sch.id',
            'role' => 'guru',
            'subject_ids' => [$subjectA->id],
        ]);

        $updateResponse->assertRedirect(route('admin.users.index'));
        $this->assertEquals(1, $guru->fresh()->approvedSubjects()->count());
        $this->assertTrue($guru->fresh()->approvedSubjects->contains($subjectA));
        $this->assertFalse($guru->fresh()->approvedSubjects->contains($subjectB));
    }

    public function test_teacher_quiz_creation_is_restricted_to_approved_subjects(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $subjectMath = Subject::create(['name' => 'Matematika Terapan']);
        $subjectGeography = Subject::create(['name' => 'Geografi Terapan']);

        // Guru hanya punya izin Matematika Terapan
        $teacher->subjects()->attach($subjectMath->id, ['status' => 'approved']);

        $this->actingAs($teacher);

        // 1. Halaman buat kuis hanya memuat Matematika Terapan untuk guru ini
        $response = $this->get(route('quiz.create'));
        $response->assertStatus(200);
        $response->assertSee('<option value="Matematika Terapan">Matematika Terapan</option>', false);
        $response->assertDontSee('<option value="Geografi Terapan">Geografi Terapan</option>', false);

        // 2. Guru mencoba menyimpan kuis dengan mapel Geografi Terapan (yang tidak dia ampu) ditolak
        $invalidQuizResponse = $this->postJson(route('quiz.store'), [
            'title' => 'Kuis Geografi Ilegal',
            'subject' => 'Geografi Terapan',
            'questions' => [
                [
                    'pertanyaan' => 'Apa nama ibukota?',
                    'pilihan' => ['Jakarta', 'Bandung', 'Surabaya', 'Medan'],
                    'kunci' => 'A',
                ],
            ],
        ]);

        $invalidQuizResponse->assertStatus(422);

        // 3. Guru menyimpan kuis dengan mapel Matematika Terapan (yang resmi dia ampu) berhasil
        $validQuizResponse = $this->postJson(route('quiz.store'), [
            'title' => 'Kuis Aljabar Dasar',
            'subject' => 'Matematika Terapan',
            'questions' => [
                [
                    'pertanyaan' => 'Berapa 2 + 2?',
                    'pilihan' => ['4', '5', '6', '7'],
                    'kunci' => 'A',
                ],
            ],
        ]);

        $validQuizResponse->assertStatus(200);
        $this->assertDatabaseHas('quizzes', [
            'user_id' => $teacher->id,
            'title' => 'Kuis Aljabar Dasar',
            'subject' => 'Matematika Terapan',
        ]);
    }
}
