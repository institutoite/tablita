<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaderboardEntry extends Model
{
    use HasFactory;

    protected $fillable = ['game_id','user_id','practice_session_id','score','grade_percent','duration_ms'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function practiceSession()
    {
        return $this->belongsTo(PracticeSession::class, 'practice_session_id');
    }
}
