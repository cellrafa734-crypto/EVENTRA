<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\CalendarGrid;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        [$month, $days, $start, $end] = CalendarGrid::make($request->month);
        $events = Event::where('campus_id', $this->cid())->public()->whereBetween('event_date', [$start, $end])->orderBy('start_time')->get()->groupBy(fn ($e) => $e->event_date->format('Y-m-d'));
        $mine = EventRegistration::where('user_id', auth()->id())->where('status', '!=', 'cancelled')->pluck('event_id')->all();

        return view('student.calendar', compact('month', 'days', 'events', 'mine'));
    }
}
