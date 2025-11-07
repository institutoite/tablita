<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('user_practice_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->unsignedTinyInteger('level');
            $table->json('tables')->nullable(); // array de enteros
            $table->boolean('timed')->default(false);
            $table->unsignedInteger('time_ms')->default(10000);
            $table->timestamps();
            $table->unique(['user_id','level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_practice_levels');
    }
};
