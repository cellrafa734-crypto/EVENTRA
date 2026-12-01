<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FacilitySchedule;
use App\Services\FacilitySchedulerService;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function __construct(private FacilitySchedulerService $svc) {}

    private function own(FacilitySchedule $s): FacilitySchedule { abort_unless($s->campus_id === $this->cid(), 404); return $s; }

    public function index(Request $request)
    {
        $schedules = FacilitySchedule::with(['facility', 'event'])->where('campus_id', $this->cid())
            ->when($request->facility, fn ($q, $f) => $q->where('facility_id', $f))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->from, fn ($q, $d) => $q->whereDate('use_date', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('use_date', '<=', $d))
            ->orderByDesc('use_date')->orderBy('start_time')->paginate(12)->withQueryString();

        return view('admin.schedules.index', ['schedules' => $schedules, 'facilities' => Facility::where('campus_id', $this->cid())->orderBy('name')->get()]);
    }

    private function formData(?FacilitySchedule $s = null): array
    {
        return [
            'schedule' => $s, 'facilities' => Facility::where('campus_id', $this->cid())->where('status', 'available')->orderBy('name')->get(),
            'events' => Event::where('campus_id', $this->cid())->whereIn('status', ['draft', 'published', 'ongoing'])->orderBy('event_date')->get(),
        ];
    }

    public function create(Request $request)
    {
        return view('admin.schedules.form', $this->formData() + ['prefill' => $request->only(['facility_id', 'event_id', 'use_date'])]);
    }

    public function edit(FacilitySchedule $schedule)
    {
        $this->own($schedule);
        abort_unless($schedule->status === 'scheduled', 403, 'Hanya jadwal aktif yang dapat diubah.');

        return view('admin.schedules.form', $this->formData($schedule) + ['prefill' => []]);
    }

    private function rules(): array
    {
        return [
            'facility_id' => ['required', \Illuminate\Validation\Rule::exists('facilities', 'id')->where('campus_id', $this->cid())],
            'event_id' => ['nullable', \Illuminate\Validation\Rule::exists('events', 'id')->where('campus_id', $this->cid())],
            'title' => 'required|string|max:255', 'use_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i|after:start_time', 'notes' => 'nullable|string|max:1000',
        ];
    }

    public function store(Request $request)
    {
        $v = $request->validate($this->rules(), ['end_time.after' => 'Jam selesai harus setelah jam mulai.', 'use_date.after_or_equal' => 'Tanggal penggunaan tidak boleh di masa lalu.']);
        $this->svc->save($v, $this->cid(), auth()->id());

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal fasilitas disimpan — tidak ada benturan.');
    }

    public function update(Request $request, FacilitySchedule $schedule)
    {
        $this->own($schedule);
        abort_unless($schedule->status === 'scheduled', 403);
        $v = $request->validate($this->rules(), ['end_time.after' => 'Jam selesai harus setelah jam mulai.']);
        $this->svc->save($v, $this->cid(), auth()->id(), $schedule);

        return redirect()->route('admin.schedules.index')->with('success', 'Jadwal diperbarui.');
    }

    public function cancel(FacilitySchedule $schedule)
    {
        $this->own($schedule)->update(['status' => 'cancelled']);

        return back()->with('success', 'Jadwal dibatalkan; fasilitas kembali tersedia pada waktu tersebut.');
    }

    /** Pemeriksaan benturan langsung (AJAX) untuk formulir jadwal. */
    public function check(Request $request)
    {
        $v = $request->validate(['facility_id' => 'required|integer', 'use_date' => 'required|date', 'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i|after:start_time', 'ignore' => 'nullable|integer']);
        abort_unless(Facility::where('campus_id', $this->cid())->whereKey($v['facility_id'])->exists(), 404);
        $c = $this->svc->conflicts($v['facility_id'], $v['use_date'], $v['start_time'], $v['end_time'], $v['ignore'] ?? null);

        return response()->json(['conflict' => $c->isNotEmpty(), 'items' => $c->map(fn ($s) => ['title' => $s->title, 'start' => substr($s->start_time, 0, 5), 'end' => substr($s->end_time, 0, 5)])->values()]);
    }
}
