<?php

namespace App\Http\Middleware;

use App\Models\Event;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Memperbarui status event (published→ongoing→completed) berdasarkan waktu; maksimal sekali per menit. */
class SyncEventStatus
{
    public function handle(Request $request, Closure $next)
    {
        if (Cache::add('eventra.sync_status', 1, 60)) {
            Event::syncStatuses();
        }

        return $next($request);
    }
}
