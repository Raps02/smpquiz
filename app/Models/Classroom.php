<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'level',
        'description',
        'is_active',
    ];

    protected $casts = [
        'level' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Sesi kuis/game yang menggunakan kelas ini berdasarkan nama kelas.
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(GameSession::class, 'class_name', 'name');
    }
}
