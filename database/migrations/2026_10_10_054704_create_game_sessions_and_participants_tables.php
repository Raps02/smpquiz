<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabel Sesi Kuis (Dibuat Guru)
        if (! Schema::hasTable('game_sessions')) {
            Schema::create('game_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('room_code', 6)->unique()->index();
                $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
                $table->string('quiz_title');
                $table->enum('mode', ['individu', 'pvp_individu', 'pvp_kelompok'])->default('individu');
                $table->enum('status', ['waiting', 'playing', 'finished'])->default('waiting')->index();
                $table->boolean('is_locked')->default(false);
                $table->timestamps();
            });
        }

        // 2. Tabel Partisipan Siswa (Sudah include avatar)
        if (! Schema::hasTable('session_participants')) {
            Schema::create('session_participants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_session_id')->constrained('game_sessions')->onDelete('cascade');
                $table->string('student_name', 100);
                $table->string('avatar', 50)->default('bx-rocket');
                $table->integer('score')->default(0);
                $table->timestamps();

                $table->index(['game_session_id', 'student_name']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_participants');
        Schema::dropIfExists('game_sessions');
    }
};
