<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function rows(Request $request)
    {
        $dates = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $dates['from'] ?? null; $to = $dates['to'] ?? null;
        return Campus::approved()
            ->withCount([
                'students' => fn ($q) => $q->where('is_active', true),
                'facilities',
                'events' => fn ($q) => $q->public()->when($from, fn ($w) => $w->whereDate('event_date', '>=', $from))->when($to, fn ($w) => $w->whereDate('event_date', '<=', $to)),
            ])->orderBy('name')->get()->map(function ($c) use ($from, $to) {
                $reg = EventRegistration::whereHas('event', fn ($q) => $q->where('campus_id', $c->id)
                    ->public()
                    ->when($from, fn ($w) => $w->whereDate('event_date', '>=', $from))->when($to, fn ($w) => $w->whereDate('event_date', '<=', $to)));
                $c->registrations_total = (clone $reg)->whereIn('status', ['registered', 'approved', 'attended'])->count();
                $c->attended_total = (clone $reg)->where('status', 'attended')->count();
                return $c;
            });
    }

    public function index(Request $request)
    {
        $rows = $this->rows($request);
        return view('super.reports', [
            'rows' => $rows,
            'totals' => ['campuses' => $rows->count(), 'events' => $rows->sum('events_count'), 'students' => $rows->sum('students_count'), 'registrations' => $rows->sum('registrations_total')],
            'byCategory' => Event::public()->whereHas('campus', fn ($q) => $q->approved())->join('event_categories', 'events.category_id', '=', 'event_categories.id')->selectRaw('event_categories.name n, count(*) c')->groupBy('event_categories.name')->orderByDesc('c')->pluck('c', 'n'),
            'byStatus' => Event::whereHas('campus', fn ($q) => $q->approved())->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->rows($request);
        return response()->streamDownload(function () use ($rows) {
            $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Kampus', 'Kota', 'Mahasiswa', 'Event', 'Fasilitas', 'Pendaftaran Aktif', 'Hadir']);
            foreach ($rows as $r) fputcsv($o, [$r->name, $r->city, $r->students_count, $r->events_count, $r->facilities_count, $r->registrations_total, $r->attended_total]);
            fclose($o);
        }, 'laporan-global-eventra-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
