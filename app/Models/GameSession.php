<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class GameSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_code',
        'user_id',
        'quiz_id',
        'quiz_title',
        'class_name',
        'session_type',
        'game_key',
        'game_theme',
        'mode',
        'status',
        'is_locked',
        'settings',
        'questions_data',
    ];

    protected $casts = [
        'is_locked' => 'boolean',
        'settings' => 'array',
        'questions_data' => 'array',
    ];

    /**
     * Guru pengampu / pembuat sesi.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias ke user pengampu.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Partisipan siswa yang bergabung ke sesi.
     */
    public function participants(): HasMany
    {
        return $this->hasMany(SessionParticipant::class, 'game_session_id');
    }

    /**
     * Ubah kolom `settings` secara atomik (baca ulang dengan row lock, ubah, simpan).
     *
     * Mencegah pembaruan bersamaan saling menimpa, mis. murid yang sedang bergabung
     * (auto sub-arena) menghapus pembagian kelompok yang baru disimpan guru.
     *
     * @param  callable(array<string, mixed>): array<string, mixed>  $mutator
     * @return array<string, mixed>
     */
    public function mutateSettings(callable $mutator): array
    {
        return DB::transaction(function () use ($mutator) {
            $locked = static::whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            $settings = $mutator($locked->settings ?? []);
            $locked->settings = $settings;
            $locked->save();
            $this->setRawAttributes($locked->getAttributes(), true);

            return $settings;
        });
    }
}
