<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('practice_sessions', 'timed')) {
                $table->boolean('timed')->default(false)->after('tables_used');
            }
        });
    }

    public function down(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('practice_sessions', 'timed')) {
                $table->dropColumn('timed');
            }
        });
    }
};
