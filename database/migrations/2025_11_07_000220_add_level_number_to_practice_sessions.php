<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('practice_sessions', 'level_number')) {
                $table->unsignedTinyInteger('level_number')->default(1)->after('user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('practice_sessions', 'level_number')) {
                $table->dropColumn('level_number');
            }
        });
    }
};
