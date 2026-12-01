<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class EventController extends Controller
{
    private const PARTICIPANT_STATUSES = ['registered', 'approved', 'attended'];
    private const STATUS_LABELS = [
        'draft' => 'Draft',
        'published' => 'Published',
        'ongoing' => 'Berlangsung',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public function index(Request $request)
    {
        $dateFilters = [
            'from' => $this->validDate($request->query('from')),
            'to' => $this->validDate($request->query('to')),
        ];
        $eventQuery = $this->filteredEvents($request, $dateFilters);

        if ($request->query('export') === 'csv') {
            return $this->exportCsv($eventQuery);
        }

        $calendarMonth = $this->calendarMonth($request->query('calendar_month'));
        $monthStart = $calendarMonth->toDateString();
        $monthEnd = $calendarMonth->copy()->endOfMonth()->toDateString();
        $events = (clone $eventQuery)->latest('event_date')->paginate(12)->withQueryString();
        $calendarEvents = (clone $eventQuery)
            ->whereBetween('event_date', [$monthStart, $monthEnd])
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->get();
        $statusCounts = $this->statusCounts();

        return view('super.events', [
            'events' => $events,
            'campuses' => Campus::orderBy('name')->get(),
            'categories' => EventCategory::orderBy('name')->get(),
            'statusCounts' => $statusCounts,
            'statusLabels' => self::STATUS_LABELS,
            'summary' => $this->summary($statusCounts),
            'dateFilters' => $dateFilters,
            'calendarMonth' => $calendarMonth,
            'calendarEvents' => $calendarEvents,
        ]);
    }

    private function filteredEvents(Request $request, array $dateFilters): Builder
    {
        return Event::with(['campus', 'category'])
            ->withCount(['registrations as participants' => fn ($query) => $query->whereIn('status', self::PARTICIPANT_STATUSES)])
            ->when($request->q, fn ($query, $search) => $query->where('title', 'like', "%$search%"))
            ->when($request->campus, fn ($query, $campus) => $query->where('campus_id', $campus))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->when($request->category, fn ($query, $category) => $query->where('category_id', $category))
            ->when($dateFilters['from'], fn ($query, $from) => $query->whereDate('event_date', '>=', $from))
            ->when($dateFilters['to'], fn ($query, $to) => $query->whereDate('event_date', '<=', $to));
    }

    private function statusCounts()
    {
        return Event::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
    }

    private function summary(Collection $statusCounts): array
    {
        $participantCounts = EventRegistration::query()
            ->select('event_id')
            ->selectRaw('COUNT(*) as participants')
            ->whereIn('status', self::PARTICIPANT_STATUSES)
            ->groupBy('event_id');
        $occupancy = Event::query()
            ->leftJoinSub($participantCounts, 'event_participants', 'event_participants.event_id', '=', 'events.id')
            ->selectRaw('COALESCE(SUM(event_participants.participants), 0) as filled')
            ->selectRaw('COALESCE(SUM(events.quota), 0) as capacity')
            ->first();

        return [
            'total' => (int) $statusCounts->sum(),
            'published' => (int) $statusCounts->get('published', 0),
            'ongoing_this_month' => Event::query()
                ->where('status', 'ongoing')
                ->whereBetween('event_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->count(),
            'occupancy' => (int) ($occupancy->capacity > 0 ? round($occupancy->filled / $occupancy->capacity * 100) : 0),
        ];
    }

    private function validDate($value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if (! $date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    private function calendarMonth($value): Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}$/D', $value)) {
            return now()->startOfMonth();
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if (! $date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m') !== $value) {
            return now()->startOfMonth();
        }

        return Carbon::instance($date)->startOfMonth();
    }

    private function exportCsv(Builder $events)
    {
        return response()->streamDownload(function () use ($events): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new \RuntimeException('Unable to open the CSV output stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Judul', 'Kampus', 'Kategori', 'Lokasi', 'Tanggal', 'Mulai', 'Selesai', 'Peserta', 'Kuota', 'Status'], ',', '"', '');

            (clone $events)->latest('event_date')->chunk(500, function ($batch) use ($stream): void {
                foreach ($batch as $event) {
                    fputcsv($stream, [
                        $this->csvCell($event->title),
                        $this->csvCell($event->campus?->name ?? ''),
                        $this->csvCell($event->category?->name ?? ''),
                        $this->csvCell($event->location),
                        $event->event_date->format('Y-m-d'),
                        substr($event->start_time, 0, 5),
                        substr($event->end_time, 0, 5),
                        (string) $event->participants,
                        (string) $event->quota,
                        $this->csvCell(self::STATUS_LABELS[$event->status] ?? ucfirst($event->status)),
                    ], ',', '"', '');
                }
            });

            fclose($stream);
        }, 'eventra-events-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csvCell(string $value): string
    {
        return preg_match('/^[\t\r\n ]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
