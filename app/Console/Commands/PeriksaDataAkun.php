<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Akun baru tidak boleh "mewarisi" riwayat akun lain.
 *
 * Gejala: guru baru langsung melihat sesi, paket soal, atau notifikasi lama. Penyebabnya data
 * yang user_id-nya menunjuk ke akun yang sudah tidak ada (mis. database hasil impor/ekspor, atau
 * akun dihapus langsung di database). Saat akun baru kebetulan mendapat id yang sama, data itu
 * ikut tampil di akun baru.
 *
 * Memeriksa (tanpa mengubah apa pun):  php artisan app:periksa-data-akun
 * Memperbaiki:                         php artisan app:periksa-data-akun --perbaiki
 *
 * Perbaikan: sesi & paket soal yatim / lebih tua dari pemiliknya dipindah ke admin (nilai siswa
 * tetap aman di Laporan admin), notifikasi lama yang terwariskan dihapus, dan penghitung id akun
 * dinaikkan agar akun baru tidak pernah memakai id lama lagi.
 */
class PeriksaDataAkun extends Command
{
    protected $signature = 'app:periksa-data-akun {--perbaiki : Pindahkan data yang salah pemilik ke admin dan rapikan penghitung id}';

    protected $description = 'Cari riwayat sesi/paket soal/notifikasi yang terwariskan ke akun lain';

    /** Toleransi selisih jam antara pembuatan akun dan data (detik). */
    private const GRACE_SECONDS = 120;

    /** Id baris yang dibuat sebelum akun pemiliknya ada (tidak mungkin terjadi secara wajar). */
    private function olderThanOwner(\Illuminate\Support\Collection $rows): \Illuminate\Support\Collection
    {
        return $rows->filter(function ($r) {
            if (! $r->made || ! $r->owner_made) {
                return false;
            }

            return strtotime((string) $r->made) < strtotime((string) $r->owner_made) - self::GRACE_SECONDS;
        })->pluck('id')->values();
    }

    public function handle(): int
    {
        $fix = (bool) $this->option('perbaiki');
        $adminId = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');

        $rows = [];
        $toMove = [];
        foreach (['game_sessions' => 'Sesi', 'quizzes' => 'Paket soal'] as $table => $label) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'user_id')) {
                continue;
            }
            $orphans = DB::table($table)->whereNotNull('user_id')
                ->whereNotIn('user_id', DB::table('users')->select('id'))
                ->pluck('id');
            $inherited = $this->olderThanOwner(
                DB::table($table)->join('users', 'users.id', '=', $table.'.user_id')
                    ->where($table.'.user_id', '!=', $adminId ?? 0)
                    ->get([$table.'.id as id', $table.'.created_at as made', 'users.created_at as owner_made'])
            );
            $rows[] = [$label, $orphans->count(), $inherited->count()];
            $toMove[$table] = $orphans->merge($inherited)->unique()->values();
        }

        $staleNotifications = collect();
        if (Schema::hasTable('notifications')) {
            $staleNotifications = $this->olderThanOwner(
                DB::table('notifications')
                    ->join('users', 'users.id', '=', 'notifications.notifiable_id')
                    ->where('notifications.notifiable_type', 'App\\Models\\User')
                    ->get(['notifications.id as id', 'notifications.created_at as made', 'users.created_at as owner_made'])
            );
            $orphanNotifications = DB::table('notifications')
                ->where('notifiable_type', 'App\\Models\\User')
                ->whereNotIn('notifiable_id', DB::table('users')->select('id'))
                ->pluck('id');
            $rows[] = ['Notifikasi', $orphanNotifications->count(), $staleNotifications->count()];
            $staleNotifications = $staleNotifications->merge($orphanNotifications)->unique()->values();
        }

        $this->table(['Data', 'Pemilik sudah tidak ada', 'Lebih tua dari akun pemiliknya'], $rows);

        $maxUser = (int) DB::table('users')->max('id');
        $maxRef = 0;
        foreach (['game_sessions', 'quizzes'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'user_id')) {
                $maxRef = max($maxRef, (int) DB::table($table)->max('user_id'));
            }
        }
        $this->line("Id akun tertinggi: {$maxUser} · id pemilik tertinggi yang dipakai data: {$maxRef}");

        $totalBad = collect($toMove)->sum(fn ($ids) => $ids->count()) + $staleNotifications->count();
        if ($totalBad === 0 && $maxRef <= $maxUser) {
            $this->info('Bersih: tidak ada riwayat yang terwariskan ke akun lain.');

            return self::SUCCESS;
        }

        if (! $fix) {
            $this->warn('Ditemukan data yang salah pemilik. Jalankan lagi dengan --perbaiki untuk merapikannya (backup database dulu).');

            return self::SUCCESS;
        }

        if (! $adminId) {
            $this->error('Tidak ada akun admin sebagai penampung data. Buat dulu: php artisan app:create-admin');

            return self::FAILURE;
        }

        DB::transaction(function () use ($toMove, $adminId, $staleNotifications) {
            foreach ($toMove as $table => $ids) {
                foreach ($ids->chunk(500) as $chunk) {
                    DB::table($table)->whereIn('id', $chunk)->update(['user_id' => $adminId]);
                }
            }
            foreach ($staleNotifications->chunk(500) as $chunk) {
                DB::table('notifications')->whereIn('id', $chunk)->delete();
            }
        });

        // Akun baru jangan pernah memakai id yang dulu dipakai data lama.
        $next = max($maxUser, $maxRef) + 1;
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE users AUTO_INCREMENT = '.(int) $next);
        } elseif ($driver === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('users', 'id'), ".(int) ($next - 1).')');
        }

        $moved = collect($toMove)->sum(fn ($ids) => $ids->count());
        $this->info("Selesai: {$moved} sesi/paket soal dipindah ke admin (id {$adminId}), {$staleNotifications->count()} notifikasi lama dihapus, id akun berikutnya mulai dari {$next}.");

        return self::SUCCESS;
    }
}
