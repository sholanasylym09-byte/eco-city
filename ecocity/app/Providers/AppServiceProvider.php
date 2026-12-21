<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support.php');
    }

    public function boot(): void
    {
        Gate::define('public', fn (?User $u) => ! $u);
        Gate::define('account', fn (User $u) => ! $u->blocked);
        Gate::define('admin', fn (User $u) => $u->admin);
        Gate::define('member', fn (User $u) => ! $u->admin);
        Gate::define('captain', fn (User $u, $id) => ! $u->admin && row('teams', $id)->captain_id === $u->id);
    }
}
