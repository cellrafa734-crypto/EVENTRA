<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function __construct(private EventRegistrationService $svc) {}

    public function index(Request $request)
    {
        $regs = EventRegistration::with('event.category')->where('user_id', auth()->id())
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest('registered_at')->paginate(10)->withQueryString();

        return view('student.registrations', ['regs' => $regs, 'counts' => EventRegistration::where('user_id', auth()->id())->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')]);
    }

    public function store(Event $event)
    {
        $reg = $this->svc->register(auth()->user(), $event);
        $msg = $event->requires_approval
            ? 'Pendaftaran terkirim dan menunggu persetujuan Admin Kampus.'
            : 'Pendaftaran berhasil! Tiket digital Anda sudah tersedia.';

        return redirect()->route('student.events.show', $event)->with('success', $msg);
    }

    public function cancel(EventRegistration $registration)
    {
        $this->svc->cancel(auth()->user(), $registration);

        return back()->with('success', 'Pendaftaran berhasil dibatalkan.');
    }

    public function ticket(EventRegistration $registration)
    {
        abort_unless($registration->user_id === auth()->id(), 404);
        abort_unless($registration->isTicketValid(), 403, 'Tiket belum tersedia: pendaftaran belum disetujui atau sudah dibatalkan.');

        return view('student.ticket', ['reg' => $registration->load(['event.campus', 'event.category', 'user'])]);
    }
}
