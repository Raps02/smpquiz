<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionParticipant extends Model implements AuthenticatableContract
{
    use Authenticatable;
    use HasFactory;

    protected $fillable = [
        'game_session_id',
        'student_name',
        'avatar',
        'score',
        'total_time',
        'team',
        'arena_id',
        'answers',
    ];

    protected $casts = [
        'score' => 'integer',
        'total_time' => 'float',
        'team' => 'integer',
        'arena_id' => 'integer',
        'answers' => 'array',
        // Waktu finis Balapan Matematika (ms sejak aba-aba GO), hanya diisi server.
        'race_finish_ms' => 'integer',
        'finished_at' => 'datetime',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->student_name;
    }

    /**
     * Sesi kuis/game yang diikuti.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'game_session_id');
    }
}
