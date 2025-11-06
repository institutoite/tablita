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
        $entries = LeaderboardEntry::with('user')
            ->where('game_id', $game->id)
            ->orderByDesc('score')
            ->limit(10)
            ->get();

        return view('leaderboard.index', compact('game','entries'));
    }
}
