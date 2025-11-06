<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('validation_codes')) return;
        Schema::table('validation_codes', function (Blueprint $table) {
            if (!Schema::hasColumn('validation_codes', 'inbound_verified_at')) {
                $table->timestamp('inbound_verified_at')->nullable()->after('expires_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('validation_codes')) return;
        Schema::table('validation_codes', function (Blueprint $table) {
            if (Schema::hasColumn('validation_codes', 'inbound_verified_at')) {
                $table->dropColumn('inbound_verified_at');
            }
        });
    }
};