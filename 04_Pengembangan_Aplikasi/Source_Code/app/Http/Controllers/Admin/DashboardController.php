<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Facility;
use App\Models\FacilitySchedule;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $c = $this->cid();
        $regs = fn () => EventRegistration::whereHas('event', fn ($q) => $q->where('campus_id', $c));
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->startOfDay());
        $perDay = $regs()->where('registered_at', '>=', $days->first())->whereIn('status', ['registered', 'approved', 'attended'])->get()->groupBy(fn ($r) => $r->registered_at->format('Y-m-d'));

        return view('admin.dashboard', [
            'stats' => [
                'events' => Event::where('campus_id', $c)->count(),
                'published' => Event::where('campus_id', $c)->where('status', 'published')->count(),
                'participants' => $regs()->whereIn('status', ['registered', 'approved', 'attended'])->count(),
                'facilities' => Facility::where('campus_id', $c)->count(),
                'students' => User::where('campus_id', $c)->where('role', 'mahasiswa')->count(),
                'pending' => $regs()->where('status', 'registered')->whereHas('event', fn ($q) => $q->where('requires_approval', true))->count(),
            ],
            'ongoing' => Event::with('category')->where('campus_id', $c)->where('status', 'ongoing')->get(),
            'upcoming' => Event::with('category')->withCount(['registrations as taken' => fn ($q) => $q->whereIn('status', ['registered', 'approved', 'attended'])])
                ->where('campus_id', $c)->where('status', 'published')->orderBy('event_date')->orderBy('start_time')->take(5)->get(),
            'schedules' => FacilitySchedule::with(['facility', 'event'])->where('campus_id', $c)->where('status', 'scheduled')->whereDate('use_date', '>=', today())->orderBy('use_date')->orderBy('start_time')->take(6)->get(),
            'recent' => $regs()->with(['user', 'event'])->latest('registered_at')->take(6)->get(),
            'chartLabels' => $days->map(fn ($d) => $d->format('d M')),
            'chartData' => $days->map(fn ($d) => ($perDay[$d->format('Y-m-d')] ?? collect())->count()),
            'calendarSoon' => Event::where('campus_id', $c)->whereIn('status', ['published', 'ongoing'])->whereBetween('event_date', [today(), today()->addDays(30)])->orderBy('event_date')->take(8)->get(),
        ]);
    }
}
