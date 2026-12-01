<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;

class DashboardController extends Controller
{
    public function index()
    {
        $u = auth()->user(); $c = $this->cid();
        $base = fn () => Event::with('category')->where('campus_id', $c);
        $myIds = EventRegistration::where('user_id', $u->id)->where('status', '!=', 'cancelled')->pluck('event_id');
        $favCats = EventRegistration::where('user_id', $u->id)->join('events', 'events.id', '=', 'event_registrations.event_id')->pluck('events.category_id')->unique();

        return view('student.dashboard', [
            // Rekomendasi: event published yang belum diikuti, diprioritaskan pada kategori yang pernah diikuti.
            'recommended' => $base()->upcoming()->whereNotIn('id', $myIds)->orderByRaw($favCats->isNotEmpty() ? 'category_id in ('.$favCats->implode(',').') desc' : '1')->orderBy('event_date')->take(3)->get(),
            'latest' => $base()->where('status', 'published')->latest('published_at')->take(4)->get(),
            'upcoming' => $base()->upcoming()->orderBy('event_date')->orderBy('start_time')->take(5)->get(),
            'categories' => EventCategory::usableBy($c)->withCount(['events' => fn ($q) => $q->where('campus_id', $c)->where('status', 'published')])->get(),
            'registrations' => EventRegistration::with('event.category')->where('user_id', $u->id)->latest('registered_at')->take(5)->get(),
            'counts' => EventRegistration::where('user_id', $u->id)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'tickets' => EventRegistration::with('event')->where('user_id', $u->id)->whereIn('status', ['registered', 'approved'])->whereHas('event', fn ($q) => $q->whereIn('status', ['published', 'ongoing']))->get()->filter->isTicketValid()->take(3),
        ]);
    }
}
