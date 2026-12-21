<?php

namespace App\Http\Middleware;

use Illuminate\Support\Facades\Auth;

class Active
{
    public function handle($r, $next)
    {
        if ($r->user()?->blocked) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return redirect('/login')->withErrors(['email' => __('eco.3')]);
        }
        if ($r->user()?->temporary && ! $r->is('profile/password', 'logout')) {
            return redirect('/profile/password')->with('ok', 'Замените временный пароль.');
        }

        return $next($r);
    }
}
