<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'icon',
        'color',
    ];

    /**
     * Relasi ke paket kuis dengan nama mapel yang bersesuaian.
     */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'subject', 'name');
    }

    /**
     * Seluruh guru yang mengajukan atau ditugaskan ke mata pelajaran ini.
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'subject_user')
            ->withPivot(['status', 'notes'])
            ->withTimestamps();
    }

    /**
     * Guru yang resmi telah disetujui mengampu mata pelajaran ini.
     */
    public function approvedTeachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'subject_user')
            ->wherePivot('status', 'approved')
            ->withPivot(['status', 'notes'])
            ->withTimestamps();
    }
}
