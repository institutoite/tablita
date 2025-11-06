<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_game_table_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->unsignedTinyInteger('table_of');
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('incorrect_count')->default(0);
            $table->timestamp('last_correct_at')->nullable();
            $table->timestamp('last_wrong_at')->nullable();
            $table->string('status', 20)->default('pending'); // pending|completed
            $table->timestamps();
            $table->unique(['user_id','game_id','table_of']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_game_table_progress');
    }
};
