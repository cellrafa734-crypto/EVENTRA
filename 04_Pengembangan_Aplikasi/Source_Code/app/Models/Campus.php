<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campus extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'username', 'email', 'phone', 'address', 'city', 'responsible_person', 'identity_document', 'status', 'rejection_reason', 'verified_by', 'verified_at'];
    protected $casts = ['verified_at' => 'datetime'];

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function students(): HasMany { return $this->hasMany(User::class)->where('role', 'mahasiswa'); }
    public function admins(): HasMany { return $this->hasMany(User::class)->where('role', 'admin_kampus'); }
    public function events(): HasMany { return $this->hasMany(Event::class); }
    public function facilities(): HasMany { return $this->hasMany(Facility::class); }
    public function facilitySchedules(): HasMany { return $this->hasMany(FacilitySchedule::class); }
    public function categories(): HasMany { return $this->hasMany(EventCategory::class); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }

    public function scopeApproved($q) { return $q->where('status', 'approved'); }
    public function isApproved(): bool { return $this->status === 'approved'; }
}
