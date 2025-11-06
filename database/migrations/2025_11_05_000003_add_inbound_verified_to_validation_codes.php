<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // No-op: 'inbound_verified_at' ya se define en la migración base de validation_codes
    }

    public function down(): void
    {
        // No-op
    }
};