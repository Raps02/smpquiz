<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filter tanggal untuk daftar sesi (Riwayat sesi & Laporan nilai).
 *
 * Parameter: date_from & date_to (format Y-m-d).
 *  - Keduanya diisi  → rentang tanggal (urutan otomatis dibalik bila terbalik).
 *  - Salah satu diisi → hanya tanggal itu.
 * Nilai yang tidak valid diabaikan.
 */
trait FiltersByDateRange
{
    /**
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}
     */
    protected function dateRangeFrom(Request $request): array
    {
        $parse = function ($value): ?CarbonImmutable {
            if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return null;
            }
            try {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
            } catch (\Throwable) {
                return null;
            }

            return $date && $date->format('Y-m-d') === $value ? $date : null;
        };

        $from = $parse($request->query('date_from'));
        $to = $parse($request->query('date_to'));

        if ($from && ! $to) {
            $to = $from;
        } elseif ($to && ! $from) {
            $from = $to;
        }
        if ($from && $to && $from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    protected function applyDateRange(Builder $query, Request $request, string $column = 'created_at'): void
    {
        [$from, $to] = $this->dateRangeFrom($request);
        if ($from && $to) {
            $query->whereBetween($column, [$from->startOfDay(), $to->endOfDay()]);
        }
    }
}
