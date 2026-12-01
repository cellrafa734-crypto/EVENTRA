<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventRegistrationService
{
    /** Daftar ke event: cek kampus, status, batas daftar, ganda, kuota — semuanya dalam transaksi + lock. */
    public function register(User $user, Event $event): EventRegistration
    {
        return DB::transaction(function () use ($user, $event) {
            $event = Event::lockForUpdate()->findOrFail($event->id);

            if ($event->campus_id !== $user->campus_id) {
                throw ValidationException::withMessages(['event' => 'Event ini bukan milik kampus Anda.']);
            }
            if ($event->status !== 'published') {
                throw ValidationException::withMessages(['event' => 'Event belum dibuka atau sudah tidak menerima pendaftaran.']);
            }
            if (now()->gt($event->registration_deadline) || $event->startsAt()->isPast()) {
                throw ValidationException::withMessages(['event' => 'Batas pendaftaran event ini sudah lewat.']);
            }

            $existing = EventRegistration::where('event_id', $event->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($existing && $existing->status !== 'cancelled') {
                throw ValidationException::withMessages(['event' => 'Anda sudah terdaftar pada event ini.']);
            }

            if ($event->seatsTaken() >= $event->quota) {
                throw ValidationException::withMessages(['event' => 'Kuota peserta sudah penuh.']);
            }

            $data = ['status' => 'registered', 'registered_at' => now(), 'approved_at' => null, 'cancelled_at' => null, 'cancel_reason' => null];
            if ($existing) {
                $existing->update($data);
                $reg = $existing;
            } else {
                $reg = EventRegistration::create($data + ['event_id' => $event->id, 'user_id' => $user->id, 'ticket_code' => $this->ticketCode()]);
            }

            NotificationService::toCampusAdmins($event->campus_id, 'registration', 'Pendaftaran baru',
                "{$user->name} mendaftar pada \"{$event->title}\".", route('admin.events.participants', $event));

            return $reg;
        });
    }

    /** Mahasiswa membatalkan: paling lambat 24 jam sebelum event mulai. */
    public function cancel(User $user, EventRegistration $reg): EventRegistration
    {
        abort_unless($reg->user_id === $user->id, 403);

        if (! $reg->isActive() || $reg->status === 'attended') {
            throw ValidationException::withMessages(['registration' => 'Pendaftaran ini tidak dapat dibatalkan.']);
        }
        if (now()->gt($reg->event->startsAt()->subHours(24))) {
            throw ValidationException::withMessages(['registration' => 'Pembatalan hanya dapat dilakukan paling lambat 24 jam sebelum event dimulai.']);
        }

        $reg->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'Dibatalkan oleh mahasiswa']);

        return $reg;
    }

    /** Admin mengubah status peserta: approve | reject | attend | cancel */
    public function adminAction(EventRegistration $reg, string $action, ?string $reason = null): EventRegistration
    {
        return DB::transaction(function () use ($reg, $action, $reason) {
            $event = $reg->event;
            match ($action) {
                'approve' => $this->guard($reg->status === 'registered' && $event->requires_approval, 'Pendaftaran ini tidak menunggu persetujuan.')
                    ?: $reg->update(['status' => 'approved', 'approved_at' => now()]),
                'reject', 'cancel' => $this->guard($reg->isActive() && $reg->status !== 'attended', 'Pendaftaran ini tidak dapat dibatalkan.')
                    ?: $reg->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $reason ?: ($action === 'reject' ? 'Ditolak oleh Admin Kampus' : 'Dibatalkan oleh Admin Kampus')]),
                'attend' => $this->guard($reg->isTicketValid() && in_array($reg->status, ['registered', 'approved'], true), 'Peserta belum berstatus sah untuk dicatat hadir.')
                    ?: $reg->update(['status' => 'attended', 'attended_at' => now()]),
                default => throw ValidationException::withMessages(['action' => 'Aksi tidak dikenal.']),
            };

            $msg = ['approve' => 'disetujui', 'reject' => 'ditolak', 'cancel' => 'dibatalkan oleh Admin', 'attend' => 'dicatat hadir'][$action];
            NotificationService::send($reg->user_id, 'registration', 'Status pendaftaran diperbarui',
                "Pendaftaran Anda pada \"{$event->title}\" {$msg}.", route('student.registrations.index'));

            return $reg->refresh();
        });
    }

    private function guard(bool $ok, string $message): void
    {
        if (! $ok) throw ValidationException::withMessages(['registration' => $message]);
    }

    private function ticketCode(): string
    {
        do { $code = 'EVT-'.strtoupper(Str::random(8)); } while (EventRegistration::where('ticket_code', $code)->exists());
        return $code;
    }
}
