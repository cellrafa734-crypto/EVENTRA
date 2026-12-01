<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\FacilitySchedule;
use App\Support\CalendarGrid;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        [$month, $days, $start, $end] = CalendarGrid::make($request->month);
        $events = Event::where('campus_id', $this->cid())->whereIn('status', ['published', 'ongoing', 'completed', 'draft'])->whereBetween('event_date', [$start, $end])->orderBy('start_time')->get()->groupBy(fn ($e) => $e->event_date->format('Y-m-d'));
        $sched = FacilitySchedule::with('facility')->where('campus_id', $this->cid())->where('status', '!=', 'cancelled')->whereBetween('use_date', [$start, $end])->orderBy('start_time')->get()->groupBy(fn ($s) => $s->use_date->format('Y-m-d'));

        return view('admin.calendar', compact('month', 'days', 'events', 'sched'));
    }
}
