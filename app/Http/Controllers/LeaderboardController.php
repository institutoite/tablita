<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\LeaderboardEntry;
use Illuminate\Support\Facades\Auth;

class LeaderboardController extends Controller
{
    public function index(string $slug = 'multiplication')
    {
        $game = Game::where('slug',$slug)->firstOrFail();
        // Filtro por período: all|month|week|today (default: all)
        $period = request()->query('period', 'all');
    $q = LeaderboardEntry::with(['user','practiceSession'])->where('game_id', $game->id);
        switch($period){
            case 'today':
                $q->whereDate('created_at', now()->toDateString());
                break;
            case 'week':
                $q->where('created_at', '>=', now()->startOfWeek());
                break;
            case 'month':
                $q->where('created_at', '>=', now()->startOfMonth());
                break;
            case 'all':
            default:
                // sin filtro
                break;
        }
        // Paginación simple
        $perPage = 25;
        $page = max(1, (int) request()->query('page', 1));
        $total = (clone $q)->count();
        $entries = (clone $q)->orderByDesc('score')
            ->skip(($page-1)*$perPage)
            ->take($perPage)
            ->get();
        $totalPages = (int) ceil($total / $perPage);

        // Calcular mejores insignias
        $bestGrade = $entries->max('grade_percent');
        $bestTime = $entries->min('duration_ms');

        return view('leaderboard.index', [
            'game' => $game,
            'entries' => $entries,
            'period' => $period,
            'bestGrade' => $bestGrade,
            'bestTime' => $bestTime,
            'page' => $page,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'total' => $total,
        ]);
    }
}
