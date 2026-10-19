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
        'team',
    ];

    protected $casts = [
        'score' => 'integer',
        'team' => 'integer',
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
