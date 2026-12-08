<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    protected $fillable = ['user_id', 'post_id', 'comment'];

    // Relasi ke User (Many-to-One)
    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }

    // Relasi ke Post (Many-to-One)
    public function post()
    {
        return $this->belongsTo('App\Models\Post');
    }
}