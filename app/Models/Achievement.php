<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Achievement extends Model
{
    use HasFactory;

    protected $fillable = ['game_id','slug','name','tier','description','icon'];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}
