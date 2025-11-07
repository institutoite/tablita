<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Game;
use App\Models\LeaderboardEntry;
use App\Models\PracticeSession;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserLevelBest;
use App\Models\UserGameTableProgress;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class GameProgressService
{
    /**
     * Actualiza el progreso por tabla (3 aciertos para completar) y retorna el listado actualizado.
     * @return array<int,array{table_of:int, correct:int, incorrect:int, status:string}>
     */
    public function updateTableProgress(User $user, Game $game, PracticeSession $session): array
    {
        // Recorremos los intentos de la sesión para acumular por tabla_of
        $byTable = [];
        foreach ($session->attempts as $a) {
            $t = (int) $a->table_of;
            if (!isset($byTable[$t])) $byTable[$t] = ['correct' => 0, 'incorrect' => 0];
            if ($a->correct) $byTable[$t]['correct']++; else $byTable[$t]['incorrect']++;
        }

        $now = now();
        foreach ($byTable as $t => $counters) {
            /** @var UserGameTableProgress $row */
            $row = UserGameTableProgress::firstOrCreate(
                ['user_id' => $user->id, 'game_id' => $game->id, 'table_of' => $t],
                ['correct_count' => 0, 'incorrect_count' => 0, 'status' => 'pending']
            );
            if ($counters['correct'] > 0) {
                $row->correct_count += $counters['correct'];
                $row->last_correct_at = $now;
            }
            if ($counters['incorrect'] > 0) {
                $row->incorrect_count += $counters['incorrect'];
                $row->last_wrong_at = $now;
            }
            if ($row->correct_count >= 3 && $row->status !== 'completed') {
                $row->status = 'completed';
            }
            $row->save();
        }

        // Devolvemos el progreso de tablas usadas en la sesión (si estaban definidas)
        $tables = is_array($session->tables_used) ? $session->tables_used : [];
        $out = [];
        foreach ($tables as $t) {
            $row = UserGameTableProgress::where('user_id',$user->id)->where('game_id',$game->id)->where('table_of',$t)->first();
            $out[] = [
                'table_of' => (int) $t,
                'correct' => (int) ($row->correct_count ?? 0),
                'incorrect' => (int) ($row->incorrect_count ?? 0),
                'status' => $row?->status ?? 'pending',
            ];
        }

        return $out;
    }

    /**
     * Actualiza progreso por operación (a×b) en un nivel con umbral dado.
     * Si se completan las 11 operaciones de una tabla con >= threshold, otorga medalla por tabla.
     * Si se completan todas las tablas seleccionadas (1..11) del nivel, otorga medalla master.
     */
    public function updateOperationProgress(User $user, Game $game, int $levelNumber, int $threshold, PracticeSession $session, array $selectedTables = []): void
    {
        $now = now();
        // 1) Actualizar conteos por operación solo para aciertos
        foreach ($session->attempts as $a) {
            if (!$a->correct) {
                $this->bumpOperationWrong($user->id, $game->id, $levelNumber, (int)$a->table_of, (int)$a->n, $now);
                continue;
            }
            $this->bumpOperationCorrect($user->id, $game->id, $levelNumber, (int)$a->table_of, (int)$a->n, $now);
        }

        // 2) Otorgar medallas por tabla completada (11 ops alcanzan threshold)
        $tables = !empty($selectedTables) ? $selectedTables : (is_array($session->tables_used) ? $session->tables_used : []);
        foreach ($tables as $t) {
            $masteredCount = \DB::table('user_operation_progress')
                ->where('user_id', $user->id)
                ->where('game_id', $game->id)
                ->where('level_number', $levelNumber)
                ->where('table_of', (int)$t)
                ->where('correct_count', '>=', $threshold)
                ->count();
            if ($masteredCount >= 11) {
                $slug = sprintf('multiplication-l%02d-t%02d', $levelNumber, $t);
                $ach = Achievement::firstOrCreate(
                    ['slug' => $slug, 'game_id' => $game->id],
                    ['name' => 'Medalla de la Tabla '.$t.' del nivel '.$levelNumber, 'tier' => 1]
                );
                UserAchievement::firstOrCreate(
                    ['user_id' => $user->id, 'achievement_id' => $ach->id],
                    ['awarded_at' => $now]
                );
            }
        }

        // 3) Medalla master si todas las tablas (1..11) están completas
        $allTables = range(1,11);
        $in = \DB::table('user_operation_progress')
            ->select('table_of')
            ->where('user_id',$user->id)
            ->where('game_id',$game->id)
            ->where('level_number',$levelNumber)
            ->where('correct_count','>=',$threshold)
            ->groupBy('table_of')
            ->havingRaw('COUNT(*) >= 11')
            ->pluck('table_of')
            ->all();
        sort($in);
        if ($in === $allTables) {
            $slugM = sprintf('multiplication-l%02d-master', $levelNumber);
            $achM = Achievement::firstOrCreate(
                ['slug' => $slugM, 'game_id' => $game->id],
                ['name' => 'Maestr@ de las Tablas — Nivel '.$levelNumber, 'tier' => 2]
            );
            UserAchievement::firstOrCreate(
                ['user_id' => $user->id, 'achievement_id' => $achM->id],
                ['awarded_at' => $now]
            );
        }
    }

    protected function bumpOperationCorrect(int $userId, int $gameId, int $level, int $t, int $n, $now): void
    {
        $row = \DB::table('user_operation_progress')->where([
            'user_id' => $userId,
            'game_id' => $gameId,
            'level_number' => $level,
            'table_of' => $t,
            'n' => $n,
        ])->first();
        if (!$row) {
            \DB::table('user_operation_progress')->insert([
                'user_id' => $userId,
                'game_id' => $gameId,
                'level_number' => $level,
                'table_of' => $t,
                'n' => $n,
                'correct_count' => 1,
                'incorrect_count' => 0,
                'last_correct_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            \DB::table('user_operation_progress')->where('id', $row->id)->update([
                'correct_count' => ($row->correct_count + 1),
                'last_correct_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    protected function bumpOperationWrong(int $userId, int $gameId, int $level, int $t, int $n, $now): void
    {
        $row = \DB::table('user_operation_progress')->where([
            'user_id' => $userId,
            'game_id' => $gameId,
            'level_number' => $level,
            'table_of' => $t,
            'n' => $n,
        ])->first();
        if (!$row) {
            \DB::table('user_operation_progress')->insert([
                'user_id' => $userId,
                'game_id' => $gameId,
                'level_number' => $level,
                'table_of' => $t,
                'n' => $n,
                'correct_count' => 0,
                'incorrect_count' => 1,
                'last_wrong_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            \DB::table('user_operation_progress')->where('id', $row->id)->update([
                'incorrect_count' => ($row->incorrect_count + 1),
                'last_wrong_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
    /**
     * Si todas las tablas seleccionadas del usuario están completas (>=3 aciertos), otorga la medalla básica.
     */
    public function maybeAwardBasicMedal(User $user, Game $game, array $selectedTables): ?UserAchievement
    {
        if (empty($selectedTables)) return null;
        // ¿todas completas?
        $pending = UserGameTableProgress::where('user_id',$user->id)
            ->where('game_id',$game->id)
            ->whereIn('table_of', $selectedTables)
            ->where(function($q){ $q->where('correct_count','<',3)->orWhere('status','!=','completed'); })
            ->count();
        if ($pending > 0) return null;

        $achievement = Achievement::where('game_id',$game->id)->where('slug','multiplication-basic')->first();
        if (!$achievement) return null;

        return UserAchievement::firstOrCreate(
            ['user_id' => $user->id, 'achievement_id' => $achievement->id],
            ['awarded_at' => now()]
        );
    }

    /**
     * Calcula un score simple y lo registra en el ranking.
     * Score base: grade_percent * 1000 - average_ms_per_question (cuanto menor tiempo, mayor score neto)
     */
    public function registerLeaderboard(User $user, Game $game, PracticeSession $session): LeaderboardEntry
    {
        $score = max(0, (int) ($session->grade_percent * 1000) - (int) $session->average_ms_per_question);

        return LeaderboardEntry::create([
            'game_id' => $game->id,
            'user_id' => $user->id,
            'practice_session_id' => $session->id,
            'score' => $score,
            'grade_percent' => $session->grade_percent,
            'duration_ms' => $session->duration_ms,
        ]);
    }

    /**
     * Registra el mejor resultado por nivel (score, nota y tiempo) sólo si mejora el actual.
     * Retorna array con bandera 'improved' y el registro actualizado.
     */
    public function upsertLevelBest(User $user, Game $game, PracticeSession $session): array
    {
        $level = (int) ($session->level_number ?? 1);
        $score = max(0, (int) ($session->grade_percent * 1000) - (int) $session->average_ms_per_question);

        $row = UserLevelBest::where('user_id',$user->id)
            ->where('game_id',$game->id)
            ->where('level_number',$level)
            ->first();

        $improved = false;
        if (!$row) {
            $row = UserLevelBest::create([
                'user_id' => $user->id,
                'game_id' => $game->id,
                'level_number' => $level,
                'best_score' => $score,
                'best_grade_percent' => (int) $session->grade_percent,
                'best_duration_ms' => (int) $session->duration_ms,
                'best_session_id' => $session->id,
            ]);
            $improved = true;
        } else {
            // Mejor si mayor score; empate de score: mayor nota; si empata nota: menor tiempo
            $isBetter = false;
            if ($score > $row->best_score) {
                $isBetter = true;
            } elseif ($score === (int)$row->best_score) {
                if ((int)$session->grade_percent > (int)$row->best_grade_percent) {
                    $isBetter = true;
                } elseif ((int)$session->grade_percent === (int)$row->best_grade_percent && (int)$session->duration_ms < (int)$row->best_duration_ms) {
                    $isBetter = true;
                }
            }
            if ($isBetter) {
                $row->best_score = $score;
                $row->best_grade_percent = (int) $session->grade_percent;
                $row->best_duration_ms = (int) $session->duration_ms;
                $row->best_session_id = $session->id;
                $row->save();
                $improved = true;
            }
        }

        return ['improved' => $improved, 'best' => $row];
    }
}
