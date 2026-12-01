<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model
{
    protected $fillable = ['event_id', 'user_id', 'ticket_code', 'status', 'registered_at', 'approved_at', 'cancelled_at', 'attended_at', 'cancel_reason'];
    protected $casts = ['registered_at' => 'datetime', 'approved_at' => 'datetime', 'cancelled_at' => 'datetime', 'attended_at' => 'datetime'];

    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function isActive(): bool { return in_array($this->status, ['registered', 'approved', 'attended'], true); }

    /** Tiket sah: tidak perlu persetujuan, atau sudah disetujui/hadir. */
    public function isTicketValid(): bool
    {
        if ($this->status === 'cancelled') return false;
        return ! $this->event->requires_approval || in_array($this->status, ['approved', 'attended'], true);
    }

    public function statusLabel(): string
    {
        if ($this->status === 'registered' && $this->event?->requires_approval) return 'Menunggu Persetujuan';
        return ['registered' => 'Registered', 'approved' => 'Approved', 'cancelled' => 'Cancelled', 'attended' => 'Attended'][$this->status];
    }
}
