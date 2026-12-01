<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Admin Kampus & Mahasiswa hanya dapat memakai sistem jika kampusnya berstatus approved. */
class EnsureCampusApproved
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->isSuperAdmin()) {
            $campus = $user->campus;
            if (! $campus || ! $campus->isApproved()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['login' => 'Kampus Anda belum disetujui Super Admin.']);
            }
        }

        return $next($request);
    }
}
