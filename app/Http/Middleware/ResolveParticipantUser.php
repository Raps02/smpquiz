<?php

namespace App\Http\Middleware;

use App\Models\SessionParticipant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResolveParticipantUser
{
    /**
     * Menghubungkan sesi murid tamu (guest student) ke User Resolver Request
     * agar Broadcast Channel Authorization (Reverb/Pusher) dapat mengenali
     * murid tanpa login sebagai authenticatable user untuk Presence Channels.
     */
    public function handle(Request $request, Closure $next): mixed
    {
        if (! Auth::check()) {
            $participantId = $request->session()->get('participant_id');

            if ($participantId) {
                $participant = SessionParticipant::with('session')->find($participantId);

                if ($participant) {
                    if ($participant->session && $participant->session->status !== 'finished') {
                        $request->setUserResolver(fn () => $participant);
                    } else {
                        $request->session()->forget([
                            'participant_id',
                            'room_code',
                            'student_name',
                            'avatar',
                            'player_team',
                            'arena_id',
                        ]);
                    }
                }
            }
        }

        return $next($request);
    }
}
