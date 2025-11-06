<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Asegurar índice único en phone si la columna existe
            if (!Schema::hasColumn('users', 'phone')) return;
            // Verificar si ya existe un índice con ese nombre
            $exists = collect(DB::select("SHOW INDEX FROM `users` WHERE Key_name = 'users_phone_unique'"))->isNotEmpty();
            if (!$exists) {
                $table->unique('phone', 'users_phone_unique');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone')) return;
            $table->dropUnique('users_phone_unique');
        });
    }
};
