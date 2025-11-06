<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserGameTableProgress extends Model
{
    use HasFactory;

    protected $table = 'user_game_table_progress';

    protected $fillable = [
        'user_id','game_id','table_of','correct_count','incorrect_count','last_correct_at','last_wrong_at','status'
    ];
}
