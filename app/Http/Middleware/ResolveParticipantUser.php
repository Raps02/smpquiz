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
            $participantId = $request->session()->get('participant_id')
                ?? $request->input('participant_id')
                ?? $request->header('X-Participant-ID');

            if ($participantId) {
                $participant = SessionParticipant::find($participantId);

                if ($participant) {
                    $request->setUserResolver(fn () => $participant);
                }
            }
        }

        return $next($request);
    }
}
