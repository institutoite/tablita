<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('practice_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_session_id')->constrained('practice_sessions')->cascadeOnDelete();
            $table->unsignedTinyInteger('table_of');
            $table->unsignedTinyInteger('n');
            $table->unsignedSmallInteger('answer');
            $table->unsignedSmallInteger('chosen')->nullable();
            $table->boolean('correct');
            $table->unsignedInteger('elapsed_ms');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_attempts');
    }
};
