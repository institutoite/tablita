<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $phone = env('DEMO_PHONE', '59170000000');

        User::updateOrCreate([
            'email' => 'demo@tably.local',
        ], [
            'name' => 'Usuario Demo',
            'nickname' => 'Demo',
            'phone' => $phone,
            'phone_verified_at' => null,
            'password' => 'password', // se hashea por el cast 'hashed'
            'practice_tables' => [2,3,4,5],
            'practice_timed' => false,
            'practice_time_ms' => 10000,
        ]);
    }
}
