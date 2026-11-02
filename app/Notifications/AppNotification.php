<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class AppNotification extends Notification implements ShouldBroadcast
{
    use Queueable;

    /**
     * Inisialisasi notifikasi dengan data nyata.
     */
    public function __construct(
        public string $title,
        public string $message,
        public ?string $url = null,
        public string $type = 'info',
        public ?string $icon = 'bell'
    ) {}

    /**
     * Saluran pengiriman: tersimpan permanen di database dan disiarkan realtime via WebSockets.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Representasi data yang disimpan ke tabel 'notifications' (Database).
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'type' => $this->type,
            'icon' => $this->icon,
        ];
    }

    /**
     * Payload yang disiarkan ke private channel Echo: App.Models.User.{id} (Realtime).
     */
    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'type' => $this->type,
            'icon' => $this->icon,
            'created_at' => 'Baru saja',
        ]);
    }
}
