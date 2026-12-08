<?php
namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Laravel\Lumen\Auth\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Model implements AuthenticatableContract, AuthorizableContract, JWTSubject
{
    use Authenticatable, Authorizable;

    protected $fillable = [
        'name', 'email', 'password', 'role'
    ];

    protected $hidden = [
        'password',
    ];

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    /**
 * Get the posts for the user.
 */
        public function posts()
    {
        return $this->hasMany('App\Models\Post');
    }

    // Relasi One-to-Many ke Comment
    public function comments()
    {
        return $this->hasMany('App\Models\Comment');
    }

    // Relasi One-to-One ke Profile
    public function profile()
    {
        return $this->hasOne('App\Models\Profile');
    }
}