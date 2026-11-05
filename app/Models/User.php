<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'role', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar',
    ];

    /** Email "Lupa kata sandi" berbahasa Indonesia. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetKataSandi($token));
    }

    /**
     * URL Foto Avatar Pengajar
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar && Storage::disk('public')->exists($this->avatar)) {
            return asset('storage/'.$this->avatar);
        }

        return 'https://ui-avatars.com/api/?name='.urlencode($this->name ?? 'Pengajar').'&background=047857&color=ffffff&bold=true&size=128';
    }

    /**
     * Relasi ke paket kuis buatan guru.
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'user_id');
    }

    /**
     * Relasi ke sesi kuis/game yang dibuat user.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(GameSession::class, 'user_id');
    }

    /**
     * Relasi ke seluruh mata pelajaran yang diajukan/ditugaskan.
     */
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_user')
            ->withPivot(['status', 'notes'])
            ->withTimestamps();
    }

    /**
     * Relasi ke mata pelajaran yang telah disetujui (aktif diampu).
     */
    public function approvedSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_user')
            ->wherePivot('status', 'approved')
            ->withPivot(['status', 'notes'])
            ->withTimestamps();
    }

    /**
     * Relasi ke mata pelajaran yang masih menunggu persetujuan Admin (pending).
     */
    public function pendingSubjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_user')
            ->wherePivot('status', 'pending')
            ->withPivot(['status', 'notes'])
            ->withTimestamps();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }
}
