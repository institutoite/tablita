<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'practice_time_ms')) {
                $table->unsignedInteger('practice_time_ms')->default(10000)->after('practice_timed');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'practice_time_ms')) {
                $table->dropColumn('practice_time_ms');
            }
        });
    }
};
