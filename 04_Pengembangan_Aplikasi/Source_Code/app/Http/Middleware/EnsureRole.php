<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pembatas akses berbasis role: ->middleware('role:admin_kampus') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user && in_array($user->role, $roles, true), 403, 'Anda tidak memiliki hak akses ke halaman ini.');

        return $next($request);
    }
}
