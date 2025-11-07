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
    public function index(Request $request)
    {
    /** @var \App\Models\User $user */
    $user = Auth::user();
    $level = max(1, min(5, (int) $request->query('level', 1)));
    // Preferencias por nivel
    $upl = \App\Models\UserPracticeLevel::where('user_id', $user->id)->where('level', $level)->first();
    $selected = $upl?->tables ?? ($user->practice_tables ?? []);
    $timed = (bool) ($upl?->timed ?? ($user->practice_timed ?? false));
    $perMs = (int) ($upl?->time_ms ?? ($user->practice_time_ms ?? 10000));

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

        // Récords por nivel (score, nota, tiempo) del juego de multiplicación
        $bests = [];
        $game = Game::where('slug','multiplication')->first();
        if ($game) {
            $rows = \App\Models\UserLevelBest::where('user_id', $user->id)
                ->where('game_id', $game->id)
                ->get();
            foreach ($rows as $r) {
                $bests[(int)$r->level_number] = [
                    'score' => (int) $r->best_score,
                    'grade_percent' => (int) $r->best_grade_percent,
                    'duration_ms' => (int) $r->best_duration_ms,
                    'session_id' => (int) $r->best_session_id,
                ];
            }
        }

        // Niveles dominados (para mostrar botón Mejorar)
        $masterLevels = [];
        foreach ($medals['masters'] as $m) {
            $masterLevels[(int)$m['level']] = true;
        }

        // Historial de sesiones recientes del nivel actual (máx 10)
        // Determinar el mejor session_id del nivel actual (para marcar el récord en historial)
        $bestSessionId = null;
        if (!empty($bests[$level]['session_id'])) {
            $bestSessionId = (int) $bests[$level]['session_id'];
        }

        $history = \App\Models\PracticeSession::where('user_id', $user->id)
            ->where('level_number', $level)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(function($s) use ($bestSessionId){
                $score = ((int)$s->grade_percent * 1000) - (int)$s->average_ms_per_question;
                return [
                    'id' => $s->id,
                    'ended_at' => $s->ended_at ?: $s->created_at,
                    'grade_percent' => (int)$s->grade_percent,
                    'duration_ms' => (int)$s->duration_ms,
                    'avg_ms' => (int)$s->average_ms_per_question,
                    'correct' => (int)$s->correct_count,
                    'wrong' => (int)$s->wrong_count,
                    'skipped' => (int)$s->skipped_count,
                    'score' => $score,
                    'improve' => (bool) $s->improve_mode,
                    'is_best' => $bestSessionId ? ($s->id === $bestSessionId) : false,
                ];
            });

        return view('dashboard.index', [
            'selected' => $selected,
            'timed' => $timed,
            'perMs' => $perMs,
            'medals' => $medals,
            'level' => $level,
            'bests' => $bests,
            'masterLevels' => $masterLevels,
            'history' => $history,
        ]);
    }

    public function savePracticeTables(Request $request)
    {
        $request->validate([
            'tables' => 'array',
            'tables.*' => 'integer|min:1|max:11',
            'time_per_question' => 'nullable|integer|in:5,10,15,20,30',
            'level' => 'nullable|integer|min:1|max:5',
        ]);

    /** @var \App\Models\User $user */
    $user = Auth::user();
    $level = max(1, min(5, (int) $request->input('level', 1)));
    $tables = array_values(array_unique(array_map('intval', $request->input('tables', []))));
    $seconds = (int) $request->input('time_per_question', 10);
    if (!in_array($seconds, [5,10,15,20,30])) { $seconds = 10; }
    // Guardar por nivel
    \App\Models\UserPracticeLevel::updateOrCreate(
        ['user_id' => $user->id, 'level' => $level],
        [
            'tables' => $tables,
            'timed' => $request->boolean('timed'),
            'time_ms' => $seconds * 1000,
        ]
    );

        return back()->with('success', 'Preferencias guardadas.')->withInput(['level' => $level]);
    }

    public function multiplication(Request $request)
    {
    /** @var \App\Models\User $user */
    $user = Auth::user();
        $improve = $request->boolean('improve', false);
        if (empty($selected)) {
            // default to 2 if none selected
            $selected = [2];
        }

        $target = (int) $request->query('count', 10);
        if ($target < 1) { $target = 10; }
        if ($target > 50) { $target = 50; } // safety cap

    // Preferencias por nivel
    $timed = false; $perMs = 10000; $selected = [];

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
        // Si improve=1 usar 1..11 en cualquier nivel; si no, y all_tables=1 en level=1, también 1..11
        if ((int)$request->query('all_tables', 0) === 1 && $level === 1) {
            $selected = range(1,11);
            $timed = (bool) ($user->practice_timed ?? false);
            $perMs = (int) ($user->practice_time_ms ?? 10000);
        } else {
            $upl = \App\Models\UserPracticeLevel::where('user_id',$user->id)->where('level',$level)->first();
            $selected = $upl?->tables ?? ($user->practice_tables ?? []);
            $timed = (bool) ($upl?->timed ?? ($user->practice_timed ?? false));
            $perMs = (int) ($upl?->time_ms ?? ($user->practice_time_ms ?? 10000));
        }
        // En modo mejorar usar solo las tablas seleccionadas (no forzar 1..11)
        if ($improve && empty($selected) === false) {
            // selected ya respeta preferencias; si está vacío se aplica fallback luego
        }
        if (empty($selected)) { $selected = [2]; }
        $threshold = $level; // por diseño de seeders

        // Progreso acumulado por tabla (correct_count >= threshold sobre las 11 operaciones)
        $progress = [];
        $game = \App\Models\Game::where('slug','multiplication')->first();
        $opsPending = [];
$opCounts = [];
    $isComplete = false;
    $isMasterComplete = false;
    if ($game && !empty($selected)) {
            // Traer conteos de operaciones del usuario para este nivel
            $rows = DB::table('user_operation_progress')
                ->where('user_id', $user->id)
                ->where('game_id', $game->id)
                ->where('level_number', $level)
                ->whereIn('table_of', range(1,11))
                ->get();
            $byKey = [];
            foreach ($rows as $r) { $byKey[$r->table_of.'x'.$r->n] = (int) $r->correct_count; }

            // Construir lista de pendientes (1..11 por tabla), excluyendo dominadas (>= threshold)
            $completeCandidate = true;
            foreach ($selected as $t) {
                $masteredOps = 0;
                for ($n=1; $n<=11; $n++) {
                    $cc = $byKey[$t.'x'.$n] ?? 0;
                    $opCounts[$t][$n] = $cc;
                    if ($improve) {
                        // En modo mejorar siempre generamos todas las operaciones (no filtramos por mastery)
                        $opsPending[] = ['t' => (int) $t, 'n' => (int) $n];
                        if ($cc >= $threshold) { $masteredOps++; }
                    } else {
                        if ($cc >= $threshold) { $masteredOps++; }
                        else { $opsPending[] = ['t' => (int) $t, 'n' => (int) $n]; }
                    }
                }
                $progress[$t] = [
                    'mastered' => $masteredOps,
                    'total' => 11,
                    'percent' => (int) round(($masteredOps/11)*100)
                ];
                if ($masteredOps < 11) { $completeCandidate = false; }
            }
            $isComplete = $improve ? false : $completeCandidate;

            // Calcular progreso global para todas las tablas (1..11) y maestría completa del nivel
            $masterAll = true;
            for ($t=1; $t<=11; $t++) {
                $mOps = 0;
                for ($n=1; $n<=11; $n++) {
                    $cc = $byKey[$t.'x'.$n] ?? 0;
                    if (!isset($opCounts[$t][$n])) { $opCounts[$t][$n] = $cc; }
                    if ($cc >= $threshold) { $mOps++; }
                }
                // Rellenar $progress para no seleccionadas para las coronas
                if (!isset($progress[$t])) {
                    $progress[$t] = [
                        'mastered' => $mOps,
                        'total' => 11,
                        'percent' => (int) round(($mOps/11)*100)
                    ];
                }
                if ($mOps < 11) { $masterAll = false; }
            }
            $isMasterComplete = $improve ? false : $masterAll;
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
            'isComplete' => $isComplete,
            'opCounts' => $opCounts,
            'isMasterComplete' => $isMasterComplete,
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
                'improve' => 'nullable|boolean',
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
        $session->level_number = (int) ($data['level'] ?? 1);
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
    $session->improve_mode = $request->boolean('improve');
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
            $bestInfo = $progress->upsertLevelBest($user, $game, $session);
            // Progreso por operación a nivel
            $level = (int) ($data['level'] ?? 1);
            $threshold = max(1, min(5, $level));
                // En modo mejorar no modificamos el progreso de dominio para evitar sobrecontar
                if (!$request->boolean('improve')) {
                    $progress->updateOperationProgress($user, $game, $level, $threshold, $session, $selectedTables);
                }
            // Modo mejorar: si el nivel ya estaba completo anteriormente, al repetir NO se borran progresos
            // pero podemos comparar y enviar bandera a la respuesta si se superó el mejor promedio o nota.
            $best = DB::table('practice_sessions')
                ->where('user_id', $user->id)
                ->where('level_number', $level)
                ->orderByDesc('grade_percent')
                ->orderBy('average_ms_per_question')
                ->select('grade_percent','average_ms_per_question')
                ->first();
            $isImprovement = false;
            if ($best) {
                // Mejor si: mayor grade_percent; o igual grade_percent y menor average_ms_per_question
                if ($grade > (int)$best->grade_percent) {
                    $isImprovement = true;
                } elseif ($grade === (int)$best->grade_percent && $avgMs < (int)$best->average_ms_per_question) {
                    $isImprovement = true;
                }
            } else {
                // Primera vez en el nivel
                $isImprovement = true;
            }
            $session->save(); // aseguramos persistencia con level_number antes de evaluar ranking
        } else {
            $session->save();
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
            'improved' => ($bestInfo['improved'] ?? false) || ($isImprovement ?? false),
            'best' => $bestInfo['best'] ?? null,
            'mode' => $request->boolean('improve') ? 'improve' : 'standard',
        ]);
    }

    public function resetLevel(Request $request)
    {
        $data = $request->validate([
            'level' => 'required|integer|min:1|max:5',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $level = (int) $data['level'];

        // Limpiar progreso por operación del nivel para el juego de multiplicación
        $game = Game::where('slug','multiplication')->first();
        if($game){
            DB::table('user_operation_progress')
                ->where('user_id', $user->id)
                ->where('game_id', $game->id)
                ->where('level_number', $level)
                ->delete();
        }

        // Opcional: limpiar preferencias del nivel (para que reconfigure tablas)
        \App\Models\UserPracticeLevel::where('user_id',$user->id)
            ->where('level',$level)
            ->delete();

        return response()->json(['ok'=>true]);
    }
}
