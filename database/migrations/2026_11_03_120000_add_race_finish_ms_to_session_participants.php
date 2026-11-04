<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Waktu finis Balapan Matematika (milidetik sejak aba-aba GO), dicatat server.
     */
    public function up(): void
    {
        Schema::table('session_participants', function (Blueprint $table) {
            $table->unsignedInteger('race_finish_ms')->nullable()->after('team');
        });
    }

    public function down(): void
    {
        Schema::table('session_participants', function (Blueprint $table) {
            $table->dropColumn('race_finish_ms');
        });
    }
};
