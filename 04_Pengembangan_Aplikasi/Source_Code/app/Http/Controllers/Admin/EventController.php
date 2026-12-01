<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Facility;
use App\Models\FacilitySchedule;
use App\Services\FacilitySchedulerService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function __construct(private FacilitySchedulerService $scheduler) {}

    private function own(Event $e): Event { abort_unless($e->campus_id === $this->cid(), 404); return $e; }

    public function index(Request $request)
    {
        $events = Event::with(['category'])->withCount(['registrations as taken' => fn ($q) => $q->whereIn('status', ['registered', 'approved', 'attended'])])
            ->where('campus_id', $this->cid())
            ->when($request->q, fn ($q, $s) => $q->where('title', 'like', "%$s%"))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->latest('event_date')->latest('id')->paginate(10)->withQueryString();

        return view('admin.events.index', ['events' => $events, 'categories' => EventCategory::usableBy($this->cid())->orderBy('name')->get()]);
    }

    private function formData(?Event $event = null): array
    {
        return [
            'event' => $event, 'categories' => EventCategory::usableBy($this->cid())->orderBy('name')->get(),
            'facilities' => Facility::where('campus_id', $this->cid())->where('status', 'available')->orderBy('name')->get(),
            'currentSchedule' => $event?->schedules()->where('status', 'scheduled')->first(),
        ];
    }

    public function create() { return view('admin.events.form', $this->formData()); }

    public function edit(Event $event)
    {
        $this->own($event);
        abort_if(in_array($event->status, ['completed', 'cancelled']), 403, 'Event selesai/dibatalkan tidak dapat diubah.');

        return view('admin.events.form', $this->formData($event));
    }

    private function validated(Request $request, ?Event $event = null): array
    {
        $v = $request->validate([
            'title' => 'required|string|max:255', 'description' => 'required|string|max:10000',
            'category_id' => ['required', \Illuminate\Validation\Rule::exists('event_categories', 'id')->where(fn ($q) => $q->where('is_active', true)->where(fn ($w) => $w->whereNull('campus_id')->orWhere('campus_id', $this->cid())))],
            'location' => 'required|string|max:255',
            'event_date' => ['required', 'date', $event ? 'date' : 'after_or_equal:today'],
            'start_time' => 'required|date_format:H:i', 'end_time' => 'required|date_format:H:i|after:start_time',
            'quota' => 'required|integer|min:1|max:100000', 'registration_deadline' => 'required|date',
            'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'facility_id' => ['nullable', \Illuminate\Validation\Rule::exists('facilities', 'id')->where('campus_id', $this->cid())],
        ], [
            'end_time.after' => 'Jam selesai harus setelah jam mulai.', 'event_date.after_or_equal' => 'Tanggal event tidak boleh di masa lalu.',
            'poster.image' => 'Poster harus berupa gambar.', 'poster.mimes' => 'Poster harus berformat JPG, PNG, atau WEBP.', 'poster.max' => 'Ukuran poster maksimal 2 MB.',
        ]);

        $start = Carbon::parse($v['event_date'].' '.$v['start_time']);
        if (Carbon::parse($v['registration_deadline'])->gt($start)) {
            throw ValidationException::withMessages(['registration_deadline' => 'Batas pendaftaran tidak boleh setelah event dimulai.']);
        }
        if ($event && $v['quota'] < $event->seatsTaken()) {
            throw ValidationException::withMessages(['quota' => "Kuota tidak boleh kurang dari jumlah peserta aktif ({$event->seatsTaken()})."]);
        }
        $v['requires_approval'] = $request->boolean('requires_approval');
        $v['is_featured'] = $request->boolean('is_featured');

        return $v;
    }

    /** Hubungkan event dengan fasilitas (membuat/mengubah/membatalkan jadwal fasilitas) — dipanggil dalam transaksi. */
    private function syncFacility(Event $event, ?int $facilityId): void
    {
        $current = $event->schedules()->where('status', 'scheduled')->first();
        if (! $facilityId) { $current?->update(['status' => 'cancelled']); return; }

        $this->scheduler->save([
            'facility_id' => $facilityId, 'event_id' => $event->id, 'title' => $event->title,
            'use_date' => $event->event_date->format('Y-m-d'), 'start_time' => $event->start_time, 'end_time' => $event->end_time,
        ], $this->cid(), auth()->id(), $current);
    }

    public function store(Request $request)
    {
        $v = $this->validated($request);
        $event = null; $poster = null;
        try {
            DB::transaction(function () use ($request, $v, &$event, &$poster) {
                if ($request->hasFile('poster')) $poster = $request->file('poster')->store('posters', 'public');
                $event = Event::create(collect($v)->except(['poster', 'facility_id'])->all() + [
                    'campus_id' => $this->cid(), 'created_by' => auth()->id(), 'poster' => $poster,
                    'slug' => Str::slug($v['title']).'-'.Str::lower(Str::random(5)), 'status' => 'draft',
                ]);
                $this->syncFacility($event, $v['facility_id'] ?? null);
            });
        } catch (\Throwable $e) {
            if ($poster) Storage::disk('public')->delete($poster);
            throw $e;
        }

        return redirect()->route('admin.events.index')->with('success', "Event \"{$event->title}\" disimpan sebagai draft. Publikasikan agar tampil bagi mahasiswa.");
    }

    public function update(Request $request, Event $event)
    {
        $this->own($event);
        abort_if(in_array($event->status, ['completed', 'cancelled']), 403);
        $v = $this->validated($request, $event);
        $new = null; $old = $event->poster;
        try {
            DB::transaction(function () use ($request, $v, $event, &$new) {
                $data = collect($v)->except(['poster', 'facility_id'])->all();
                if ($request->hasFile('poster')) { $new = $request->file('poster')->store('posters', 'public'); $data['poster'] = $new; }
                $event->update($data);
                $this->syncFacility($event->refresh(), $v['facility_id'] ?? null);
            });
        } catch (\Throwable $e) {
            if ($new) Storage::disk('public')->delete($new);
            throw $e;
        }
        if ($new && $old) Storage::disk('public')->delete($old);

        return redirect()->route('admin.events.index')->with('success', 'Event diperbarui.');
    }

    public function destroy(Event $event)
    {
        $this->own($event);
        $active = $event->registrations()->whereIn('status', ['registered', 'approved', 'attended'])->exists();
        if ($active && ! in_array($event->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Event memiliki pendaftar aktif. Batalkan event terlebih dahulu bila tidak jadi dilaksanakan.');
        }
        DB::transaction(function () use ($event) {
            $event->schedules()->update(['status' => 'cancelled', 'event_id' => null]);
            $event->delete();
        });
        if ($event->poster) Storage::disk('public')->delete($event->poster);

        return redirect()->route('admin.events.index')->with('success', 'Event dihapus.');
    }

    public function publish(Event $event)
    {
        $this->own($event);
        if ($event->status !== 'draft') return back()->with('error', 'Hanya event berstatus draft yang dapat dipublikasikan.');
        if ($event->startsAt()->isPast()) return back()->with('error', 'Event sudah lewat waktunya; ubah tanggal terlebih dahulu.');
        $event->update(['status' => 'published', 'published_at' => now()]);

        return back()->with('success', "Event \"{$event->title}\" dipublikasikan.");
    }

    public function cancel(Request $request, Event $event)
    {
        $this->own($event);
        $v = $request->validate(['cancel_reason' => 'required|string|min:5|max:1000'], ['cancel_reason.required' => 'Alasan pembatalan wajib diisi.']);
        if (! in_array($event->status, ['draft', 'published', 'ongoing'])) return back()->with('error', 'Event ini tidak dapat dibatalkan.');

        DB::transaction(function () use ($event, $v) {
            $event->update(['status' => 'cancelled', 'cancel_reason' => $v['cancel_reason']]);
            $event->schedules()->where('status', 'scheduled')->update(['status' => 'cancelled']);
            $regs = $event->registrations()->whereIn('status', ['registered', 'approved'])->get();
            foreach ($regs as $r) {
                $r->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'Event dibatalkan: '.$v['cancel_reason']]);
                NotificationService::send($r->user_id, 'event', 'Event dibatalkan', "\"{$event->title}\" dibatalkan. Alasan: {$v['cancel_reason']}", route('student.registrations.index'));
            }
        });

        return back()->with('success', 'Event dibatalkan; pendaftar diberi notifikasi dan jadwal fasilitas dibebaskan.');
    }
}
