<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->unsignedTinyInteger('level_number');
            $table->string('name');
            $table->unsignedTinyInteger('threshold_n');
            $table->timestamps();
            $table->unique(['game_id','level_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('levels');
    }
};
