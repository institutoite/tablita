<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('practice_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Nivel en el que se jugó la sesión (para modo mejorar y ranking específico por nivel)
            $table->unsignedTinyInteger('level_number')->default(1);
            $table->unsignedInteger('total_questions');
            $table->unsignedInteger('correct_count');
            $table->unsignedInteger('wrong_count');
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedBigInteger('duration_ms');
            $table->unsignedInteger('average_ms_per_question');
            $table->unsignedTinyInteger('grade_percent');
            $table->json('tables_used')->nullable();
            // Modo con tiempo y configuración por pregunta
            $table->boolean('timed')->default(false);
            $table->unsignedInteger('per_question_ms')->default(10000);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_sessions');
    }
};
