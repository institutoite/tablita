<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_level_bests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->unsignedTinyInteger('level_number');
            $table->unsignedInteger('best_score');
            $table->unsignedTinyInteger('best_grade_percent');
            $table->unsignedBigInteger('best_duration_ms');
            $table->foreignId('best_session_id')->nullable()->constrained('practice_sessions')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id','game_id','level_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_level_bests');
    }
};
