<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('room_code', 6)->unique();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->unsignedBigInteger('quiz_id')->nullable(); // Tanpa constraint foreign key dulu
            $table->string('quiz_title')->default('Kuis Latihan');
            $table->enum('mode', ['individu', 'pvp_individu', 'pvp_kelompok'])->default('individu');
            $table->enum('status', ['waiting', 'playing', 'finished'])->default('waiting');
            $table->timestamps();

            $table->index('room_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_sessions');
    }
};
