<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;

class ParticipantController extends Controller
{
    private function own(Event $e): Event { abort_unless($e->campus_id === $this->cid(), 404); return $e; }

    private function query(Event $event, Request $request)
    {
        return $event->registrations()->with('user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->whereHas('user', fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('nim', 'like', "%$s%")))
            ->latest('registered_at');
    }

    public function index(Request $request, Event $event)
    {
        $this->own($event);

        return view('admin.events.participants', [
            'event' => $event, 'regs' => $this->query($event, $request)->paginate(15)->withQueryString(),
            'counts' => $event->registrations()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function action(Request $request, EventRegistration $registration, string $action, EventRegistrationService $svc)
    {
        $this->own($registration->event);
        $svc->adminAction($registration, $action, $request->input('reason'));

        return back()->with('success', 'Status pendaftaran diperbarui.');
    }

    public function export(Request $request, Event $event)
    {
        $this->own($event);
        $rows = $this->query($event, $request)->get();

        return response()->streamDownload(function () use ($rows) {
            $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Kode Tiket', 'Nama', 'NIM', 'Program Studi', 'Email', 'Status', 'Waktu Daftar']);
            foreach ($rows as $r) fputcsv($o, [$r->ticket_code, $r->user->name, $r->user->nim, $r->user->study_program, $r->user->email, $r->status, $r->registered_at]);
            fclose($o);
        }, 'peserta-'.$event->slug.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
