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
        Schema::table('session_participants', function (Blueprint $table) {
            if (! Schema::hasColumn('session_participants', 'arena_id')) {
                $table->unsignedTinyInteger('arena_id')->default(1)->after('team')->index();
            }
            if (! Schema::hasColumn('session_participants', 'total_time')) {
                $table->decimal('total_time', 8, 2)->default(0.00)->after('score');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('session_participants', function (Blueprint $table) {
            if (Schema::hasColumn('session_participants', 'arena_id')) {
                $table->dropIndex(['arena_id']);
                $table->dropColumn('arena_id');
            }
            if (Schema::hasColumn('session_participants', 'total_time')) {
                $table->dropColumn('total_time');
            }
        });
    }
};
