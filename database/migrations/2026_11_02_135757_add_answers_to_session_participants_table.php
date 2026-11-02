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
            if (! Schema::hasColumn('session_participants', 'answers')) {
                $table->json('answers')->nullable()->after('total_time');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('session_participants', function (Blueprint $table) {
            if (Schema::hasColumn('session_participants', 'answers')) {
                $table->dropColumn('answers');
            }
        });
    }
};
