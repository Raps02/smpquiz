<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'question',
        'image',
        'options',
        'correct_answer',
        'explanation',
        'duration',
        'order',
        'pc_component',
        'pc_click',
    ];

    /**
     * Komponen untuk game PC 3D Lab (kunci = id yang dipakai game). Soal yang ditandai komponen
     * muncul saat komponen itu terpasang; "post" = soal penutup saat PC dinyalakan.
     */
    public const PC_COMPONENTS = [
        'mobo' => 'Motherboard',
        'cpu' => 'CPU (Prosesor)',
        'cooler' => 'CPU Cooler',
        'ram' => 'RAM',
        'm2' => 'SSD M.2',
        'gpu' => 'VGA / Kartu Grafis',
        'psu' => 'PSU (Power Supply)',
        'fan' => 'Kipas Casing',
        'panel' => 'Panel Samping (Penutup)',
        'post' => 'Penutup: Menyalakan PC (POST)',
    ];

    /** Komponen yang bisa diklik di model 3D (jawaban soal "klik komponen"). */
    public const PC_CLICKABLE = ['mobo', 'cpu', 'cooler', 'ram', 'm2', 'gpu', 'psu', 'fan', 'panel'];

    /** Bersihkan nilai komponen & mode klik dari input guru. */
    public static function normalizePcTag(mixed $component, mixed $click): array
    {
        $component = is_string($component) ? strtolower(trim($component)) : '';
        $component = array_key_exists($component, self::PC_COMPONENTS) ? $component : null;
        $click = $component !== null && in_array($component, self::PC_CLICKABLE, true) && filter_var($click, FILTER_VALIDATE_BOOLEAN);

        return [$component, $click];
    }

    protected $casts = [
        'options' => 'array',
        'duration' => 'integer',
        'order' => 'integer',
        'pc_click' => 'boolean',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }
}
