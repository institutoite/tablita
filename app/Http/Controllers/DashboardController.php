<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
    /** @var \App\Models\User $user */
    $user = Auth::user();
    $selected = $user->practice_tables ?? [];
    $timed = (bool) ($user->practice_timed ?? false);
    $perMs = (int) ($user->practice_time_ms ?? 10000);

        return view('dashboard.index', ['selected' => $selected, 'timed' => $timed, 'perMs' => $perMs]);
    }

    public function savePracticeTables(Request $request)
    {
        $request->validate([
            'tables' => 'array',
            'tables.*' => 'integer|min:1|max:12',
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

        return view('dashboard.multiplication', [
            'tables' => $selected,
            'target' => $target,
            'timed' => $timed,
            'perMs' => $perMs,
        ]);
    }

    public function submitMultiplication(Request $request)
    {
        $data = $request->validate([
            'tables' => 'array',
            'tables.*' => 'integer|min:1|max:12',
            'attempts' => 'required|array|min:1',
            'attempts.*.t' => 'required|integer|min:1|max:12',
            'attempts.*.n' => 'required|integer|min:1|max:12',
            'attempts.*.answer' => 'required|integer|min:1|max:144',
            'attempts.*.chosen' => 'nullable|integer|min:1|max:144',
            'attempts.*.correct' => 'required|boolean',
            'attempts.*.elapsed_ms' => 'required|integer|min:0',
            'started_at' => 'nullable|date',
            'ended_at' => 'nullable|date',
            'duration_ms' => 'nullable|integer|min:0',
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
        ]);
    }
}
