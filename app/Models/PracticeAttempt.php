<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PracticeAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'practice_session_id',
        'table_of',
        'n',
        'answer',
        'chosen',
        'correct',
        'elapsed_ms',
    ];

    protected $casts = [
        'correct' => 'boolean',
    ];

    public function session()
    {
        return $this->belongsTo(PracticeSession::class, 'practice_session_id');
    }
}
