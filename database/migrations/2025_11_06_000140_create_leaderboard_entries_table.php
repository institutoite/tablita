<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('leaderboard_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practice_session_id')->nullable()->constrained('practice_sessions')->nullOnDelete();
            $table->unsignedInteger('score');
            $table->unsignedTinyInteger('grade_percent');
            $table->unsignedBigInteger('duration_ms');
            $table->timestamps();
            $table->index(['game_id','score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_entries');
    }
};
