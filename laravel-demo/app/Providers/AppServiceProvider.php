<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Data akun dan koleksi hanya boleh diakses pemiliknya
        Gate::define('access-account', fn (User $authUser, User $user) => $authUser->is($user));
    }
}
