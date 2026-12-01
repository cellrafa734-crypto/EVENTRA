<?php

namespace App\Support;

use Carbon\Carbon;

class CalendarGrid
{
    /** Kembalikan [Carbon bulan, daftar sel hari (Senin pertama)] untuk query ?month=YYYY-MM. */
    public static function make(?string $month): array
    {
        try { $m = Carbon::createFromFormat('Y-m', $month ?: now()->format('Y-m'))->startOfMonth(); } catch (\Throwable) { $m = now()->startOfMonth(); }
        $start = $m->copy()->startOfWeek(Carbon::MONDAY);
        $end = $m->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $days[] = ['date' => $d->copy(), 'key' => $d->format('Y-m-d'), 'in' => $d->month === $m->month, 'today' => $d->isToday()];
        }
        return [$m, $days, $start, $end];
    }
}
