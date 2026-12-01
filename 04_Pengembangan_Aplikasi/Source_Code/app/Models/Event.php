<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    protected $fillable = ['campus_id', 'category_id', 'created_by', 'title', 'slug', 'description', 'poster', 'location', 'event_date', 'start_time', 'end_time', 'quota', 'registration_deadline', 'requires_approval', 'is_featured', 'status', 'cancel_reason', 'published_at'];
    protected $casts = ['event_date' => 'date', 'registration_deadline' => 'datetime', 'published_at' => 'datetime', 'requires_approval' => 'boolean', 'is_featured' => 'boolean'];

    public const STATUS_LABEL = ['draft' => 'Draft', 'published' => 'Published', 'ongoing' => 'Ongoing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function category(): BelongsTo { return $this->belongsTo(EventCategory::class, 'category_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function registrations(): HasMany { return $this->hasMany(EventRegistration::class); }
    public function schedules(): HasMany { return $this->hasMany(FacilitySchedule::class); }

    public function getRouteKeyName(): string { return 'slug'; }

    public function startsAt(): Carbon { return Carbon::parse($this->event_date->format('Y-m-d').' '.$this->start_time); }
    public function endsAt(): Carbon { return Carbon::parse($this->event_date->format('Y-m-d').' '.$this->end_time); }

    /** Jumlah kursi terpakai (registered + approved + attended). */
    public function seatsTaken(): int
    {
        return $this->registrations()->whereIn('status', ['registered', 'approved', 'attended'])->count();
    }
    public function seatsLeft(): int { return max(0, $this->quota - $this->seatsTaken()); }

    public function scopePublic($q) { return $q->whereIn('status', ['published', 'ongoing', 'completed']); }
    public function scopeOpen($q) { return $q->whereIn('status', ['published', 'ongoing']); }
    public function scopeUpcoming($q) { return $q->where('status', 'published')->where('event_date', '>=', now()->toDateString()); }

    /** Sinkronisasi status berdasarkan waktu sekarang (dipakai middleware & perintah artisan). */
    public static function syncStatuses(): int
    {
        $now = now();
        $n = 0;
        foreach (static::whereIn('status', ['published', 'ongoing'])->get() as $e) {
            $new = $e->status;
            if ($now->gte($e->endsAt())) $new = 'completed';
            elseif ($now->gte($e->startsAt())) $new = 'ongoing';
            if ($new !== $e->status) { $e->update(['status' => $new]); $n++; }
        }
        FacilitySchedule::where('status', 'scheduled')->get()
            ->each(function ($s) use ($now) {
                if ($now->gte(\Carbon\Carbon::parse($s->use_date->format('Y-m-d').' '.$s->end_time))) $s->update(['status' => 'completed']);
            });
        return $n;
    }

    public function posterUrl(): string
    {
        return $this->poster ? asset('storage/'.$this->poster) : asset('assets/img/poster-default.svg');
    }

    public function isRegistrationOpen(): bool
    {
        return $this->status === 'published' && now()->lte($this->registration_deadline) && $this->startsAt()->isFuture();
    }
}
