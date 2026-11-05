<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda soal untuk game PC 3D Lab: komponen yang dibahas soal (mis. "cpu"),
     * dan apakah soal dijawab dengan mengklik komponen 3D (bukan memilih A–D).
     */
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('pc_component', 20)->nullable()->after('explanation');
            $table->boolean('pc_click')->default(false)->after('pc_component');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['pc_component', 'pc_click']);
        });
    }
};
