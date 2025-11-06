<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        DB::table('games')->updateOrInsert(
            ['slug' => 'multiplication'],
            ['name' => 'Tabla de multiplicar', 'description' => 'Resuelve multiplicaciones y completa 3 aciertos por tabla.', 'created_at' => $now, 'updated_at' => $now]
        );

        // Medalla básica por completar todas las tablas seleccionadas con 3 aciertos
        $gameId = DB::table('games')->where('slug','multiplication')->value('id');
        if ($gameId) {
            // Niveles por defecto L1..L5 con thresholds 1..5
            for ($lvl=1; $lvl<=5; $lvl++) {
                DB::table('levels')->updateOrInsert(
                    ['game_id' => $gameId, 'level_number' => $lvl],
                    ['name' => 'Nivel '.$lvl, 'threshold_n' => $lvl, 'created_at' => $now, 'updated_at' => $now]
                );
            }

            // Medallas por tabla y nivel + medalla master por nivel
            for ($lvl=1; $lvl<=5; $lvl++) {
                for ($t=1; $t<=11; $t++) {
                    $slug = sprintf('multiplication-l%02d-t%02d', $lvl, $t);
                    DB::table('achievements')->updateOrInsert(
                        ['slug' => $slug, 'game_id' => $gameId],
                        ['name' => 'Medalla de la Tabla '.$t.' del nivel '.$lvl, 'tier' => 1, 'description' => 'Completa la tabla '.$t.' en el nivel '.$lvl, 'icon' => null, 'created_at' => $now, 'updated_at' => $now]
                    );
                }
                $slugMaster = sprintf('multiplication-l%02d-master', $lvl);
                DB::table('achievements')->updateOrInsert(
                    ['slug' => $slugMaster, 'game_id' => $gameId],
                    ['name' => 'Maestr@ de las Tablas — Nivel '.$lvl, 'tier' => 2, 'description' => 'Completa todas las tablas del 1 al 11 en el nivel '.$lvl, 'icon' => null, 'created_at' => $now, 'updated_at' => $now]
                );
            }

            DB::table('achievements')->updateOrInsert(
                ['slug' => 'multiplication-basic', 'game_id' => $gameId],
                ['name' => 'Medalla básica', 'tier' => 1, 'description' => 'Completa 3 aciertos en cada tabla seleccionada.', 'icon' => null, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
