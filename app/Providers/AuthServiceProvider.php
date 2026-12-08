<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Post;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Boot the authentication services for the application.
     *
     * @return void
     */
    public function boot()
    {
        // Here you may define how you wish users to be authenticated for your Lumen
        // application. The callback which receives the incoming request instance
        // should return either a User instance or null. You're free to obtain
        // the User instance via an API token or any other method necessary.

        /**
         * Register policy
         */

        // Register Post policy: Read All
        Gate::define('read-post', function ($user) {
            return $user->role == 'editor' || $user->role == 'admin';
        });

        // Register Post policy: Create Post (Tantangan 1)
        Gate::define('create-post', function ($user) {
            return $user->role == 'editor' || $user->role == 'admin';
        });

        // Register Post policy: Read Detail Post (Tantangan 2)
        Gate::define('read-detail-post', function ($user, $post) {
            if ($user->role == 'admin') {
                return true;
            } else if ($user->role == 'editor') {
                return $post->user_id == $user->id;
            } else {
                return false;
            }
        });

        // Register Post policy: Update Post (Modul Utama)
        Gate::define('update-post', function ($user, $post) {
            // check is admin or is editor
            if ($user->role == 'admin') {
                // if admin return true
                return true;
            } else if ($user->role == 'editor') {
                // if editor check user id
                return $post->user_id == $user->id;
            } else {
                return false;
            }
        });

        // Register Post policy: Delete Post (Tantangan 3)
        Gate::define('delete-post', function ($user, $post) {
            if ($user->role == 'admin') {
                return true;
            } else if ($user->role == 'editor') {
                return $post->user_id == $user->id;
            } else {
                return false;
            }
        });

        /** Register policy End */

        // authentication start
        $this->app['auth']->viaRequest('api', function ($request) {
            if ($request->input('api_token')) {
                return User::where('api_token', $request->input('api_token'))->first();
            }
        });
        // authentication end
    }
}
