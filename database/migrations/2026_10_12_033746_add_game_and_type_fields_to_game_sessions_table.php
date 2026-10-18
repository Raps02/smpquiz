<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('game_sessions', 'session_type')) {
                $table->enum('session_type', ['kuis', 'game'])->default('kuis')->after('quiz_title');
            }
            if (! Schema::hasColumn('game_sessions', 'game_key')) {
                $table->string('game_key', 50)->nullable()->after('session_type');
            }
            if (! Schema::hasColumn('game_sessions', 'game_theme')) {
                $table->string('game_theme', 50)->nullable()->after('game_key');
            }
            if (! Schema::hasColumn('game_sessions', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('status');
            }
            if (! Schema::hasColumn('game_sessions', 'settings')) {
                $table->json('settings')->nullable()->after('is_locked');
            }
            if (! Schema::hasColumn('game_sessions', 'questions_data')) {
                $table->json('questions_data')->nullable()->after('settings');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('game_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'session_type',
                'game_key',
                'game_theme',
                'is_locked',
                'settings',
                'questions_data',
            ]);
        });
    }
};
