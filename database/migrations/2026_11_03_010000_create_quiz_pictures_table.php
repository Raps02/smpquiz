<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_pictures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('quiz_id')->nullable()->index();
            $table->string('image_path');
            $table->json('answers');
            $table->string('style', 16)->default('smooth');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_pictures');
    }
};
