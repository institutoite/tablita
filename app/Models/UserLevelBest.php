<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLevelBest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'game_id',
        'level_number',
        'best_score',
        'best_grade_percent',
        'best_duration_ms',
        'best_session_id',
    ];
}
