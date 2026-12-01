<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    use HasFactory;

    protected $fillable = ['campus_id', 'name', 'type', 'capacity', 'location', 'description', 'photo', 'status'];

    public const TYPES = ['aula' => 'Aula', 'auditorium' => 'Auditorium', 'ruang_seminar' => 'Ruang Seminar', 'ruang_pertemuan' => 'Ruang Pertemuan', 'lapangan' => 'Lapangan', 'ruang_kelas' => 'Ruang Kelas'];
    public const STATUSES = ['available' => 'Tersedia', 'maintenance' => 'Perawatan', 'unavailable' => 'Tidak Tersedia'];

    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function schedules(): HasMany { return $this->hasMany(FacilitySchedule::class); }

    public function typeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    public function photoUrl(): string
    {
        return $this->photo ? asset('storage/'.$this->photo) : asset('assets/img/facility-default.svg');
    }
}
