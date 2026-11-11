<?php

namespace App\Http\Middleware;

use App\Models\SessionParticipant;
use App\Services\PeekService;
use App\Support\PlayerCookie;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResolveParticipantUser
{
    private const PARTICIPANT_KEYS = ['participant_id', 'room_code', 'student_name', 'avatar', 'player_team', 'arena_id'];

    /** Rute yang menandai murid keluar; jangan dihitung sebagai heartbeat "online". */
    private const NON_PRESENCE_ROUTES = ['game.leave', 'game.finish', 'game.presence'];

    /**
     * Menghubungkan sesi murid tamu (guest student) ke User Resolver Request
     * agar Broadcast Channel Authorization (Reverb/Pusher) dapat mengenali
     * murid tanpa login sebagai authenticatable user untuk Presence Channels.
     *
     * Tambahan:
     * - Memulihkan `participant_id` dari cookie cadangan bila sesi browser kehilangannya
     *   (murid tidak "terlempar" ke beranda atau tertolak karena ruangan terkunci).
     * - Mencatat heartbeat online setiap kali murid mengakses ruangannya.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        if (! Auth::check()) {
            $participantId = $request->session()->get('participant_id');
            $participant = null;

            if (! $participantId) {
                $participant = $this->restoreFromCookie($request);
            } else {
                $participant = SessionParticipant::with('session')->find($participantId);

                if ($participant && (! $participant->session || $participant->session->status === 'finished')) {
                    $request->session()->forget(self::PARTICIPANT_KEYS);
                    $participant = null;
                }
            }

            if ($participant) {
                $request->setUserResolver(fn () => $participant);
                $this->recordPresence($request, $participant);
            }
        }

        return $next($request);
    }

    private function restoreFromCookie(Request $request): ?SessionParticipant
    {
        $ref = PlayerCookie::read($request);
        if (! $ref) {
            return null;
        }

        // Pulihkan hanya bila murid tidak sedang menuju ruangan lain.
        $sessionRoom = $request->session()->get('room_code');
        $routeRoom = $request->route()?->parameter('room_code');
        if (($sessionRoom && $sessionRoom !== $ref['r']) || ($routeRoom && $routeRoom !== $ref['r'])) {
            return null;
        }

        $participant = SessionParticipant::with('session')->find($ref['p']);
        $valid = $participant
            && $participant->session
            && $participant->session->room_code === $ref['r']
            && $participant->session->status !== 'finished'
            && $participant->finished_at === null
            && ! in_array($ref['r'], (array) $request->session()->get('finished_rooms', []), true);

        if (! $valid) {
            PlayerCookie::forget();

            return null;
        }

        $request->session()->forget(['left_game_guard', 'left_room_code']);
        $request->session()->put([
            'participant_id' => $participant->id,
            'room_code' => $participant->session->room_code,
            'student_name' => $participant->student_name,
            'avatar' => $participant->avatar,
            'player_team' => $participant->team,
            'arena_id' => $participant->arena_id ?? 1,
        ]);

        return $participant;
    }

    private function recordPresence(Request $request, SessionParticipant $participant): void
    {
        $route = $request->route();
        if (! $route || in_array($route->getName(), self::NON_PRESENCE_ROUTES, true)) {
            return;
        }

        $routeRoom = $route->parameter('room_code');
        if (! $routeRoom || ! $participant->session || $routeRoom !== $participant->session->room_code) {
            return;
        }

        try {
            PeekService::touch($participant->session, (int) $participant->id);
        } catch (\Throwable $e) {
            // Heartbeat bersifat pelengkap; jangan gagalkan request murid.
        }
    }
}
