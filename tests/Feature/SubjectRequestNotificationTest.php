<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengajuan mata pelajaran memunculkan notifikasi: ke admin saat diajukan,
 * ke guru saat disetujui / ditolak.
 */
class SubjectRequestNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function titles(User $u): array
    {
        return $u->fresh()->notifications->pluck('data.title')->all();
    }

    public function test_request_notifies_admins_and_decision_notifies_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin2 = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $ipa = Subject::create(['name' => 'IPA']);
        $ips = Subject::create(['name' => 'IPS']);

        $this->actingAs($teacher)->post(route('settings.subject.request'), ['subject_id' => $ipa->id])->assertRedirect();
        $this->actingAs($teacher)->post(route('settings.subject.request'), ['subject_id' => $ips->id])->assertRedirect();

        $this->assertSame(['Pengajuan Mata Pelajaran', 'Pengajuan Mata Pelajaran'], $this->titles($admin));
        $this->assertCount(2, $this->titles($admin2));
        $this->assertSame([], $this->titles($teacher));
        $messages = $admin->fresh()->notifications->pluck('data.message')->implode(' | ');
        $this->assertStringContainsString('"IPA"', $messages);
        $this->assertStringContainsString('"IPS"', $messages);

        $this->actingAs($admin)->post(route('admin.subject_requests.approve', [$teacher->id, $ipa->id]))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.subject_requests.reject', [$teacher->id, $ips->id]))->assertRedirect();

        $titles = $this->titles($teacher);
        sort($titles);
        $this->assertSame(['Pengajuan Mata Pelajaran Disetujui', 'Pengajuan Mata Pelajaran Ditolak'], $titles);
    }

    public function test_deciding_a_nonexistent_request_sends_nothing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $subject = Subject::create(['name' => 'Seni']);

        $this->actingAs($admin)->post(route('admin.subject_requests.approve', [$teacher->id, $subject->id]));

        $this->assertSame([], $this->titles($teacher));
    }
}
