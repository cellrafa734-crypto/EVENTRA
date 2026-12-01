<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    public function home()
    {
        $base = fn () => Event::with(['category', 'campus'])->whereHas('campus', fn ($q) => $q->approved());
        $stats = Cache::remember('eventra.landing.stats.v1', 60, fn () => [
            'campuses' => Campus::approved()->count(),
            'events' => Event::public()->whereHas('campus', fn ($q) => $q->approved())->count(),
            'students' => User::where('role', 'mahasiswa')->where('is_active', true)->whereHas('campus', fn ($q) => $q->approved())->count(),
            'facilities' => Facility::whereHas('campus', fn ($q) => $q->approved())->count(),
        ]);

        return view('public.home', [
            'featured' => $base()->where('is_featured', true)->upcoming()->orderBy('event_date')->take(3)->get(),
            'latest' => $base()->public()->latest('published_at')->take(6)->get(),
            'upcoming' => $base()->upcoming()->orderBy('event_date')->orderBy('start_time')->take(4)->get(),
            'categories' => EventCategory::whereNull('campus_id')->where('is_active', true)->withCount(['events' => fn ($q) => $q->public()->whereHas('campus', fn ($campus) => $campus->approved())])->get(),
            'stats' => $stats,
        ]);
    }

    public function events(Request $request)
    {
        $events = Event::with(['category', 'campus'])->public()->whereHas('campus', fn ($q) => $q->approved())
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('location', 'like', "%$s%")))
            ->when($request->category, fn ($q, $c) => $q->whereHas('category', fn ($w) => $w->where('slug', $c)))
            ->when($request->campus, fn ($q, $c) => $q->where('campus_id', $c))
            ->when($request->date, fn ($q, $d) => $q->whereDate('event_date', $d))
            ->orderByRaw("FIELD(status,'ongoing','published','completed')")->orderBy('event_date')->paginate(9)->withQueryString();

        return view('public.events', [
            'events' => $events, 'categories' => EventCategory::whereNull('campus_id')->where('is_active', true)->get(),
            'campuses' => Campus::approved()->orderBy('name')->get(),
        ]);
    }

    public function show(Event $event)
    {
        abort_unless(in_array($event->status, ['published', 'ongoing', 'completed']) && $event->campus->isApproved(), 404);
        $event->load(['category', 'campus']);
        $related = Event::public()->where('id', '!=', $event->id)->where('category_id', $event->category_id)->take(3)->get();

        return view('public.event-show', compact('event', 'related'));
    }

    public function facilities()
    {
        return view('public.facilities', [
            'facilities' => Facility::with('campus')->whereHas('campus', fn ($q) => $q->approved())->orderBy('campus_id')->orderBy('name')->paginate(9),
        ]);
    }

    public function about() { return view('public.about', ['campuses' => Campus::approved()->orderBy('name')->get()]); }
}
