<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index()
    {
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $growth = $months->map(fn ($m) => Event::whereYear('created_at', $m->year)->whereMonth('created_at', $m->month)->count());
        // Bounded daily aggregates power the dashboard's 12-month trends and sparklines without loading model rows.
        $rangeStart = now()->subMonths(12)->startOfMonth();
        $eventCreatedByDay = Event::query()->where('created_at', '>=', $rangeStart)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupBy('day')
            ->pluck('total', 'day')->map(fn ($count) => (int) $count)->all();
        $eventPublishedByDay = Event::query()->whereNotNull('published_at')->where('published_at', '>=', $rangeStart)
            ->selectRaw('DATE(published_at) as day, COUNT(*) as total')->groupBy('day')
            ->pluck('total', 'day')->map(fn ($count) => (int) $count)->all();
        $campusCreatedByDay = Campus::query()->where('created_at', '>=', $rangeStart)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupBy('day')
            ->pluck('total', 'day')->map(fn ($count) => (int) $count)->all();
        $usersCreatedByDay = User::query()->whereIn('role', ['admin_kampus', 'mahasiswa'])
            ->where('created_at', '>=', $rangeStart)
            ->selectRaw('role, DATE(created_at) as day, COUNT(*) as total')->groupBy('role', 'day')->get()
            ->groupBy('role')->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [$row->day => (int) $row->total])->all());

        $sparkMonths = collect(range(11, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $monthlySpark = function (array $dailyCounts) use ($sparkMonths) {
            return $sparkMonths->map(function ($month) use ($dailyCounts) {
                $prefix = $month->format('Y-m');
                $total = 0;
                foreach ($dailyCounts as $day => $count) {
                    if (str_starts_with((string) $day, $prefix)) $total += $count;
                }
                return $total;
            })->all();
        };
        $periodDelta = function (array $dailyCounts) {
            $today = now()->toDateString();
            $currentStart = now()->subDays(29)->toDateString();
            $previousStart = now()->subDays(59)->toDateString();
            $previousEnd = now()->subDays(30)->toDateString();
            $current = $previous = 0;
            foreach ($dailyCounts as $day => $count) {
                if ($day >= $currentStart && $day <= $today) $current += $count;
                elseif ($day >= $previousStart && $day <= $previousEnd) $previous += $count;
            }
            return ['current' => $current, 'previous' => $previous, 'change' => $current - $previous];
        };

        $adminCreatedByDay = $usersCreatedByDay->get('admin_kampus', []);
        $studentCreatedByDay = $usersCreatedByDay->get('mahasiswa', []);
        $kpiTrends = [
            'campuses' => ['spark' => $monthlySpark($campusCreatedByDay), 'delta' => $periodDelta($campusCreatedByDay)],
            'admins' => ['spark' => $monthlySpark($adminCreatedByDay), 'delta' => $periodDelta($adminCreatedByDay)],
            'events' => ['spark' => $monthlySpark($eventCreatedByDay), 'delta' => $periodDelta($eventCreatedByDay)],
            'students' => ['spark' => $monthlySpark($studentCreatedByDay), 'delta' => $periodDelta($studentCreatedByDay)],
        ];
        $dailyChart = collect(range(365, 0))->map(function ($daysAgo) use ($eventCreatedByDay, $eventPublishedByDay) {
            $day = now()->startOfDay()->subDays($daysAgo)->toDateString();
            return [
                'date' => $day,
                'created' => $eventCreatedByDay[$day] ?? 0,
                'published' => $eventPublishedByDay[$day] ?? 0,
            ];
        })->values();

        $recentEvents = Event::with(['campus:id,name', 'category:id,name,icon'])
            ->withCount(['registrations as seats_taken' => fn ($q) => $q->whereIn('status', ['registered', 'approved', 'attended'])])
            ->latest('created_at')->paginate(8, ['*'], 'events_page')->withQueryString();
        $pendingCampuses = Campus::withCount('admins')->where('status', 'pending')->latest()->take(5)->get();
        $campusRankings = Campus::withCount('events')->orderByDesc('events_count')->take(5)->get(['id', 'name', 'city']);
        $categoryEvents = EventCategory::where('is_active', true)->withCount('events')->orderByDesc('events_count')->take(6)->get(['id', 'name', 'icon']);
        $facilityStatusCounts = Facility::whereHas('campus', fn ($q) => $q->approved())->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $weekEventCount = Event::public()->whereHas('campus', fn ($q) => $q->approved())
            ->whereIn('status', ['published', 'ongoing'])
            ->whereBetween('event_date', [today()->toDateString(), today()->addDays(6)->toDateString()])->count();

        $activities = collect();
        Campus::latest()->take(3)->get(['id', 'name', 'created_at'])->each(function ($campus) use ($activities) {
            $activities->push([
                'icon' => 'bi-building-add', 'kind' => 'campus',
                'title' => 'Kampus mengajukan pendaftaran', 'description' => $campus->name,
                'at' => $campus->created_at, 'url' => route('super.campuses.show', $campus),
            ]);
        });
        Event::with('campus:id,name')->latest()->take(3)->get(['id', 'campus_id', 'title', 'published_at', 'created_at'])->each(function ($event) use ($activities) {
            $published = (bool) $event->published_at;
            $activities->push([
                'icon' => $published ? 'bi-megaphone' : 'bi-calendar2-plus', 'kind' => 'event',
                'title' => $published ? 'Event dipublikasikan' : 'Event dibuat',
                'description' => $event->title.' · '.($event->campus?->name ?? 'Kampus'),
                'at' => $event->published_at ?? $event->created_at,
                'url' => route('super.events.index', ['q' => $event->title]),
            ]);
        });
        EventRegistration::with(['user:id,name', 'event:id,title'])->latest()->take(3)->get()->each(function ($registration) use ($activities) {
            $activities->push([
                'icon' => 'bi-person-plus', 'kind' => 'registration',
                'title' => 'Mahasiswa mendaftar event',
                'description' => ($registration->user?->name ?? 'Mahasiswa').' · '.($registration->event?->title ?? 'Event'),
                'at' => $registration->created_at,
                'url' => route('super.events.index', ['q' => $registration->event?->title ?? '']),
            ]);
        });
        $activities = $activities->sortByDesc('at')->take(6)->values();

        $calendarMonth = now()->startOfMonth();
        $calendarEventsByDay = Event::whereBetween('event_date', [$calendarMonth->toDateString(), $calendarMonth->copy()->endOfMonth()->toDateString()])
            ->where('status', '!=', 'cancelled')->get(['id', 'title', 'event_date', 'status'])->groupBy(fn ($event) => $event->event_date->format('Y-m-d'));
        $calendarDays = collect(range(1, $calendarMonth->daysInMonth))->map(function ($day) use ($calendarMonth, $calendarEventsByDay) {
            $date = $calendarMonth->copy()->day($day);
            return [
                'day' => $day,
                'date' => $date->toDateString(),
                'today' => $date->isToday(),
                'events' => $calendarEventsByDay->get($date->toDateString(), collect()),
            ];
        });

        $stats = Cache::remember('eventra.super.dashboard.stats.v1', 60, fn () => [
            'campuses' => Campus::approved()->count(),
            'approved' => Campus::approved()->count(),
            'pending' => Campus::where('status', 'pending')->count(),
            'admins' => User::where('role', 'admin_kampus')->where('is_active', true)->whereHas('campus', fn ($q) => $q->approved())->count(),
            'events' => Event::public()->whereHas('campus', fn ($q) => $q->approved())->count(),
            'students' => User::where('role', 'mahasiswa')->where('is_active', true)->whereHas('campus', fn ($q) => $q->approved())->count(),
            'registrations' => EventRegistration::whereIn('status', ['registered', 'approved', 'attended'])
                ->whereHas('event', fn ($q) => $q->public()->whereHas('campus', fn ($campus) => $campus->approved()))->count(),
        ]);

        return view('super.dashboard', [
            'stats' => $stats,
            'recentCampuses' => Campus::latest()->take(6)->get(),
            'chartLabels' => $months->map(fn ($m) => $m->translatedFormat('M Y')),
            'chartData' => $growth,
            'statusChart' => Event::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'dailyChart' => $dailyChart,
            'kpiTrends' => $kpiTrends,
            'recentEvents' => $recentEvents,
            'pendingCampuses' => $pendingCampuses,
            'campusRankings' => $campusRankings,
            'categoryEvents' => $categoryEvents,
            'facilityStatusCounts' => $facilityStatusCounts,
            'weekEventCount' => $weekEventCount,
            'activities' => $activities,
            'calendarMonth' => $calendarMonth,
            'calendarOffset' => $calendarMonth->isoWeekday() - 1,
            'calendarDays' => $calendarDays,
        ]);
    }
}
