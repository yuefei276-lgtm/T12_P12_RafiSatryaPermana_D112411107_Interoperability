<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    // Post -> table_name = posts
    // custome table name :
    // protected $table='table_name'

    // define cloumn name
    protected $fillable = array('title', 'content', 'status', 'user_id', 'image');

    // untuk melakukan update field created_at dan updated_at secara otomatis
    public $timestamps = true;

        public function user()
    {
        return $this->belongsTo('App\Models\User');
    }

    // Relasi One-to-Many ke Comment
    public function comments()
    {
        return $this->hasMany('App\Models\Comment');
    }
}
