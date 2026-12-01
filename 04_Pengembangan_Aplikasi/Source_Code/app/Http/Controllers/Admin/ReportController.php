<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FacilitySchedule;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function data(Request $r): array
    {
        $c = $this->cid(); $from = $r->from; $to = $r->to;
        $range = fn ($q, $col) => $q->when($from, fn ($w) => $w->whereDate($col, '>=', $from))->when($to, fn ($w) => $w->whereDate($col, '<=', $to));

        $events = $range(Event::with('category')->where('campus_id', $c)->withCount([
            'registrations as registered_n' => fn ($q) => $q->whereIn('status', ['registered', 'approved', 'attended']),
            'registrations as attended_n' => fn ($q) => $q->where('status', 'attended'),
            'registrations as cancelled_n' => fn ($q) => $q->where('status', 'cancelled'),
        ]), 'event_date')->orderBy('event_date')->get();

        $usage = $range(FacilitySchedule::where('campus_id', $c)->where('status', '!=', 'cancelled'), 'use_date')->get()->groupBy('facility_id');
        $facilities = Facility::where('campus_id', $c)->orderBy('name')->get()->map(function ($f) use ($usage) {
            $rows = $usage->get($f->id, collect());
            $f->usage_count = $rows->count();
            $f->usage_hours = round($rows->sum(fn ($s) => (strtotime($s->end_time) - strtotime($s->start_time)) / 3600), 1);
            return $f;
        });
        $schedules = $range(FacilitySchedule::with(['facility', 'event'])->where('campus_id', $c), 'use_date')->orderBy('use_date')->orderBy('start_time')->get();

        return compact('events', 'facilities', 'schedules');
    }

    public function index(Request $request)
    {
        return view('admin.reports', $this->data($request) + ['tab' => $request->tab ?: 'event']);
    }

    public function export(Request $request)
    {
        $d = $this->data($request); $tab = $request->tab ?: 'event';
        return response()->streamDownload(function () use ($d, $tab) {
            $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
            if ($tab === 'event') { fputcsv($o, ['Event', 'Kategori', 'Tanggal', 'Status', 'Kuota', 'Peserta Aktif', 'Hadir', 'Batal']); foreach ($d['events'] as $e) fputcsv($o, [$e->title, $e->category->name, $e->event_date->format('Y-m-d'), $e->status, $e->quota, $e->registered_n, $e->attended_n, $e->cancelled_n]); }
            elseif ($tab === 'fasilitas') { fputcsv($o, ['Fasilitas', 'Jenis', 'Kapasitas', 'Jumlah Penggunaan', 'Total Jam']); foreach ($d['facilities'] as $f) fputcsv($o, [$f->name, $f->typeLabel(), $f->capacity, $f->usage_count, $f->usage_hours]); }
            else { fputcsv($o, ['Tanggal', 'Mulai', 'Selesai', 'Fasilitas', 'Kegiatan', 'Event', 'Status']); foreach ($d['schedules'] as $s) fputcsv($o, [$s->use_date->format('Y-m-d'), substr($s->start_time, 0, 5), substr($s->end_time, 0, 5), $s->facility->name, $s->title, $s->event?->title, $s->status]); }
            fclose($o);
        }, "laporan-$tab-".now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
