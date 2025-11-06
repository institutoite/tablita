<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('practice_sessions', 'per_question_ms')) {
                $table->unsignedInteger('per_question_ms')->default(10000)->after('timed');
            }
        });
    }

    public function down(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('practice_sessions', 'per_question_ms')) {
                $table->dropColumn('per_question_ms');
            }
        });
    }
};
