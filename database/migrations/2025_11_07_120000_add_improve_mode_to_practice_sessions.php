<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('practice_sessions') && !Schema::hasColumn('practice_sessions','improve_mode')) {
            Schema::table('practice_sessions', function (Blueprint $table) {
                $table->boolean('improve_mode')->default(false)->after('per_question_ms');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('practice_sessions') && Schema::hasColumn('practice_sessions','improve_mode')) {
            Schema::table('practice_sessions', function (Blueprint $table) {
                $table->dropColumn('improve_mode');
            });
        }
    }
};
