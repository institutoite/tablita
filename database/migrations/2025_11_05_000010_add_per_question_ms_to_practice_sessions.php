<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // No-op: 'per_question_ms' se define en la migración base de practice_sessions
    }

    public function down(): void
    {
        // No-op
    }
};
