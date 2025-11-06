<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PracticeSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'total_questions',
        'correct_count',
        'wrong_count',
        'skipped_count',
        'duration_ms',
        'average_ms_per_question',
        'grade_percent',
        'tables_used',
        'timed',
        'per_question_ms',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'tables_used' => 'array',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'timed' => 'boolean',
        'per_question_ms' => 'integer',
    ];

    public function attempts()
    {
        return $this->hasMany(PracticeAttempt::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
