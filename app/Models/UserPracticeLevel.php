<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPracticeLevel extends Model
{
    use HasFactory;

    protected $table = 'user_practice_levels';

    protected $fillable = [
        'user_id',
        'level',
        'tables',
        'timed',
        'time_ms',
    ];

    protected $casts = [
        'tables' => 'array',
        'timed' => 'boolean',
        'time_ms' => 'integer',
    ];
}
