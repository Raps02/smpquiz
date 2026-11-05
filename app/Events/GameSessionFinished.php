<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GameSessionFinished implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public string $roomCode
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        // Semua channel game yang mungkin didengarkan murid, termasuk channel per Sub-Arena.
        // Sebelumnya Tarik Tambang (tug-of-war.*) & Benteng Kuis (game-room.*) tidak pernah
        // menerima pemberitahuan sesi ditutup.
        $channels = [];
        foreach (['game', 'mv', 'game-room', 'tug-of-war'] as $prefix) {
            $channels[] = new PresenceChannel($prefix.'.'.$this->roomCode);
            for ($arena = 1; $arena <= \App\Http\Controllers\SessionController::MAX_ARENAS; $arena++) {
                $channels[] = new PresenceChannel($prefix.'.'.$this->roomCode.'.a'.$arena);
            }
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'GameSessionFinished';
    }

    /**
     * Data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'status' => 'finished',
            'room_code' => $this->roomCode,
        ];
    }
}
