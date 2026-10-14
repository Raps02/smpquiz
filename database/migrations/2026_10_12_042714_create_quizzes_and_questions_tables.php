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
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('subject')->default('matematika');
            $table->string('grade')->default('7');
            $table->string('topic')->default('Materi Umum');
            $table->string('difficulty')->default('Sedang');
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_per_question')->default(20);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->text('question');
            $table->json('options');
            $table->string('correct_answer', 10)->default('A');
            $table->text('explanation')->nullable();
            $table->unsignedInteger('duration')->default(20);
            $table->unsignedInteger('order')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
        Schema::dropIfExists('quizzes');
    }
};
