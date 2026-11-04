<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Notifikasi header (Tandai Dibaca) & logout pada layout dashboard.
 */
class HeaderNotificationAndLogoutTest extends TestCase
{
    use RefreshDatabase;

    private function makeNotification(User $user, string $title, bool $read = false)
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => AppNotification::class,
            'data' => ['title' => $title, 'message' => 'Pesan '.$title, 'type' => 'info', 'icon' => 'bell'],
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_dashboard_defines_csrf_token_for_notification_script(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        $this->makeNotification($user, 'Sesi Baru');

        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

        // Sebelumnya `csrfToken` dipakai tanpa pernah didefinisikan (ReferenceError saat diklik).
        $this->assertStringContainsString("const csrfToken = document.querySelector('meta[name=\"csrf-token\"]')", $html);
        $this->assertStringContainsString('id="btnMarkAllNotifRead"', $html);
        $this->assertStringContainsString('data-count="1"', $html);
        $this->assertStringContainsString('data-logout-form', $html);
    }

    public function test_mark_all_read_marks_only_own_unread_notifications(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        $other = User::factory()->create(['role' => 'guru']);
        $this->makeNotification($user, 'A');
        $this->makeNotification($user, 'B');
        $this->makeNotification($other, 'Milik orang lain');

        $this->actingAs($user)
            ->postJson(route('notifications.mark_all_read'))
            ->assertOk()
            ->assertJson(['success' => true, 'unread_count' => 0]);

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_mark_single_notification_read_returns_remaining_count_and_blocks_idor(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        $other = User::factory()->create(['role' => 'guru']);
        $first = $this->makeNotification($user, 'Satu');
        $this->makeNotification($user, 'Dua');
        $foreign = $this->makeNotification($other, 'Asing');

        $this->actingAs($user)
            ->postJson(route('notifications.read', $first->id))
            ->assertOk()
            ->assertJson(['success' => true, 'unread_count' => 1]);

        $this->actingAs($user)
            ->postJson(route('notifications.read', $foreign->id))
            ->assertNotFound();

        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_logout_redirects_without_slow_clear_site_data_header(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse($response->headers->has('Clear-Site-Data'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }
}
