<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Waktu murid menyelesaikan sesi (menekan Selesai atau menjawab semua soal).
     * Murid yang sudah selesai tidak boleh masuk lagi dan mengulang dari awal.
     */
    public function up(): void
    {
        Schema::table('session_participants', function (Blueprint $table) {
            $table->timestamp('finished_at')->nullable()->after('race_finish_ms');
        });
    }

    public function down(): void
    {
        Schema::table('session_participants', function (Blueprint $table) {
            $table->dropColumn('finished_at');
        });
    }
};
