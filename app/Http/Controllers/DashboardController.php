<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Game;
use App\Models\UserAchievement;
use App\Services\GameProgressService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
    /** @var \App\Models\User $user */
    $user = Auth::user();
    $selected = $user->practice_tables ?? [];
    $timed = (bool) ($user->practice_timed ?? false);
    $perMs = (int) ($user->practice_time_ms ?? 10000);

        // Medallas conseguidas
        $earned = UserAchievement::with('achievement')
            ->where('user_id', $user->id)
            ->get();
        $medals = [
            'tables' => [], // [ [level=>L, table=>t, name=>...], ... ]
            'masters' => [], // [ [level=>L, name=>...], ... ]
        ];
        foreach ($earned as $ua) {
            $ach = $ua->achievement;
            if (!$ach || !$ach->slug) continue;
            $slug = $ach->slug;
            if (preg_match('/^multiplication-l(\d{2})-t(\d{2})$/', $slug, $m)) {
                $L = (int) ltrim($m[1], '0');
                $t = (int) ltrim($m[2], '0');
                $medals['tables'][] = ['level' => $L, 'table' => $t, 'name' => $ach->name];
            } elseif (preg_match('/^multiplication-l(\d{2})-master$/', $slug, $m)) {
                $L = (int) ltrim($m[1], '0');
                $medals['masters'][] = ['level' => $L, 'name' => $ach->name];
            }
        }

        return view('dashboard.index', [
            'selected' => $selected,
            'timed' => $timed,
            'perMs' => $perMs,
            'medals' => $medals,
        ]);
    }

    public function savePracticeTables(Request $request)
    {
        $request->validate([
            'tables' => 'array',
            'tables.*' => 'integer|min:1|max:11',
            'time_per_question' => 'nullable|integer|in:5,10,15,20,30'
        ]);

    /** @var \App\Models\User $user */
    $user = Auth::user();
    $tables = array_values(array_unique(array_map('intval', $request->input('tables', []))));
    $user->practice_tables = $tables;
    $user->practice_timed = $request->boolean('timed');
    $seconds = (int) $request->input('time_per_question', 10);
    if (!in_array($seconds, [5,10,15,20,30])) { $seconds = 10; }
    $user->practice_time_ms = $seconds * 1000;
    $user->save();

        return back()->with('success', 'Preferencias guardadas.');
    }

    public function multiplication(Request $request)
    {
    /** @var \App\Models\User $user */
    $user = Auth::user();
    $selected = $user->practice_tables ?? [];
        if (empty($selected)) {
            // default to 2 if none selected
            $selected = [2];
        }

        $target = (int) $request->query('count', 10);
        if ($target < 1) { $target = 10; }
        if ($target > 50) { $target = 50; } // safety cap

        $timed = (bool) ($user->practice_timed ?? false);
        $perMs = (int) ($user->practice_time_ms ?? 10000);

        // Nivel (1..5 por defecto) con umbral n dinámico = nivel
        $requestedLevel = max(1, min(5, (int) $request->query('level', 1)));
        // Desbloqueo: el nivel 2 y superiores requieren la medalla master del nivel anterior
        $earnedSlugs = \App\Models\UserAchievement::join('achievements','achievements.id','=','user_achievements.achievement_id')
            ->where('user_achievements.user_id',$user->id)
            ->pluck('achievements.slug')->all();
        $unlockedMax = 1;
        for($L=1;$L<=5;$L++){
            if($L===1){ $unlockedMax = max($unlockedMax,1); continue; }
            $prevSlug = sprintf('multiplication-l%02d-master',$L-1);
            if(in_array($prevSlug,$earnedSlugs,true)){
                $unlockedMax = $L;
            } else {
                break;
            }
        }
        $level = min($requestedLevel, $unlockedMax);
        $threshold = $level; // por diseño de seeders

        // Progreso acumulado por tabla (correct_count >= threshold sobre las 11 operaciones)
        $progress = [];
        $game = \App\Models\Game::where('slug','multiplication')->first();
        $opsPending = [];
        if ($game && !empty($selected)) {
            // Traer conteos de operaciones del usuario para este nivel
            $rows = DB::table('user_operation_progress')
                ->where('user_id', $user->id)
                ->where('game_id', $game->id)
                ->where('level_number', $level)
                ->whereIn('table_of', $selected)
                ->get();
            $byKey = [];
            foreach ($rows as $r) { $byKey[$r->table_of.'x'.$r->n] = (int) $r->correct_count; }

            // Construir lista de pendientes (1..11 por tabla), excluyendo dominadas (>= threshold)
            foreach ($selected as $t) {
                $masteredOps = 0;
                for ($n=1; $n<=11; $n++) {
                    $cc = $byKey[$t.'x'.$n] ?? 0;
                    if ($cc >= $threshold) { $masteredOps++; }
                    else { $opsPending[] = ['t' => (int) $t, 'n' => (int) $n]; }
                }
                $progress[$t] = [
                    'mastered' => $masteredOps,
                    'total' => 11,
                    'percent' => (int) round(($masteredOps/11)*100)
                ];
            }
            // Si no hay registros previos y no se generaron pendientes (raro), rellenar todas las operaciones
            if ($rows->isEmpty() && empty($opsPending)) {
                foreach ($selected as $t) {
                    for ($n=1;$n<=11;$n++) { $opsPending[] = ['t'=>(int)$t,'n'=>(int)$n]; }
                }
            }
        } elseif (!empty($selected)) {
            // Fallback si el juego no existe (semilla no aplicada): generar todas las combinaciones
            foreach ($selected as $t) {
                for ($n=1;$n<=11;$n++) { $opsPending[] = ['t'=>(int)$t,'n'=>(int)$n]; }
            }
        }

        return view('dashboard.multiplication', [
            'tables' => $selected,
            'target' => $target,
            'timed' => $timed,
            'perMs' => $perMs,
            'level' => $level,
            'threshold' => $threshold,
            'tablesProgress' => $progress,
            'opsPending' => $opsPending,
            'unlockedMax' => $unlockedMax,
        ]);
    }

    public function submitMultiplication(Request $request, GameProgressService $progress)
    {
        $data = $request->validate([
            'tables' => 'array',
            'tables.*' => 'integer|min:1|max:11',
            'attempts' => 'required|array|min:1',
            'attempts.*.t' => 'required|integer|min:1|max:11',
            'attempts.*.n' => 'required|integer|min:1|max:11',
            'attempts.*.answer' => 'required|integer|min:1|max:144',
            'attempts.*.chosen' => 'nullable|integer|min:1|max:144',
            'attempts.*.correct' => 'required|boolean',
            'attempts.*.elapsed_ms' => 'required|integer|min:0',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
            'duration_ms' => 'nullable|integer|min:0',
            'level' => 'nullable|integer|min:1|max:5',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $attempts = $data['attempts'];
        $total = count($attempts);
        $correct = collect($attempts)->where('correct', true)->count();
        $wrong = collect($attempts)->where('correct', false)->whereNotNull('chosen')->count();
        $skipped = collect($attempts)->whereNull('chosen')->count();
        $durationMs = $data['duration_ms'] ?? (isset($data['started_at'], $data['ended_at'])
            ? (strtotime($data['ended_at']) - strtotime($data['started_at'])) * 1000
            : array_sum(array_column($attempts, 'elapsed_ms')));
        $avgMs = $total > 0 ? (int) round($durationMs / $total) : 0;
        $grade = $total > 0 ? (int) round(($correct / $total) * 100) : 0;

        $session = new \App\Models\PracticeSession();
        $session->user_id = $user->id;
    $session->timed = (bool) ($request->input('timed', false));
    $session->per_question_ms = (int) ($request->input('per_question_ms', 10000));
        $session->total_questions = $total;
        $session->correct_count = $correct;
        $session->wrong_count = $wrong;
        $session->skipped_count = $skipped;
        $session->duration_ms = $durationMs;
        $session->average_ms_per_question = $avgMs;
        $session->grade_percent = $grade;
        $session->tables_used = $data['tables'] ?? ($user->practice_tables ?? []);
        $session->started_at = $data['started_at'] ?? null;
        $session->ended_at = $data['ended_at'] ?? null;
        $session->save();

        foreach ($attempts as $a) {
            $session->attempts()->create([
                'table_of' => (int)$a['t'],
                'n' => (int)$a['n'],
                'answer' => (int)$a['answer'],
                'chosen' => isset($a['chosen']) ? (int)$a['chosen'] : null,
                'correct' => (bool)$a['correct'],
                'elapsed_ms' => (int)$a['elapsed_ms'],
            ]);
        }

        // Progreso, medallas y ranking para el juego "multiplication"
        $game = Game::where('slug','multiplication')->first();
        $awarded = null; $tablesProgress = [];
        if ($game) {
            $session->load('attempts');
            $tablesProgress = $progress->updateTableProgress($user, $game, $session);
            $selectedTables = $data['tables'] ?? ($user->practice_tables ?? []);
            $awarded = $progress->maybeAwardBasicMedal($user, $game, $selectedTables);
            $progress->registerLeaderboard($user, $game, $session);
            // Progreso por operación a nivel
            $level = (int) ($data['level'] ?? 1);
            $threshold = max(1, min(5, $level));
            $progress->updateOperationProgress($user, $game, $level, $threshold, $session, $selectedTables);
        }

        return response()->json([
            'ok' => true,
            'session_id' => $session->id,
            'summary' => [
                'total' => $total,
                'correct' => $correct,
                'wrong' => $wrong,
                'skipped' => $skipped,
                'duration_ms' => $durationMs,
                'average_ms_per_question' => $avgMs,
                'grade_percent' => $grade,
            ],
            'tables_progress' => $tablesProgress,
            'medal_awarded' => $awarded ? $awarded->achievement_id : null,
        ]);
    }
}
