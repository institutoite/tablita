<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\PracticeSession;

class PracticeSessionController extends Controller
{
    public function show(int $id)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $session = PracticeSession::with('attempts')->where('id',$id)->where('user_id',$user->id)->firstOrFail();
        // Calcular métricas adicionales
        $score = ((int)$session->grade_percent * 1000) - (int)$session->average_ms_per_question;
        $tablesUsed = $session->tables_used ?? [];
        // Agrupar intentos por tabla
        $grouped = [];
        foreach($session->attempts as $a){
            $grouped[$a->table_of][] = $a;
        }
        ksort($grouped);
        return view('sessions.show', [
            'session' => $session,
            'score' => $score,
            'tablesUsed' => $tablesUsed,
            'groupedAttempts' => $grouped,
        ]);
    }
}
