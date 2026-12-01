<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::with('category')->where('campus_id', $this->cid())->public()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('location', 'like', "%$s%")))
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->date, fn ($q, $d) => $q->whereDate('event_date', $d))
            ->when(! $request->filled('show_past'), fn ($q) => $q->whereIn('status', ['published', 'ongoing']))
            ->orderBy('event_date')->orderBy('start_time')->paginate(9)->withQueryString();

        return view('student.events.index', ['events' => $events, 'categories' => EventCategory::usableBy($this->cid())->orderBy('name')->get()]);
    }

    public function show(Event $event)
    {
        abort_unless($event->campus_id === $this->cid() && $event->status !== 'draft', 404);
        $event->load(['category', 'campus', 'schedules.facility']);

        return view('student.events.show', [
            'event' => $event, 'taken' => $event->seatsTaken(),
            'registration' => $event->registrations()->where('user_id', auth()->id())->first(),
        ]);
    }
}
