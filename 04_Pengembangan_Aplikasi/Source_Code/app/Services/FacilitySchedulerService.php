<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Facility;
use App\Models\FacilitySchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FacilitySchedulerService
{
    /**
     * Jadwal 'scheduled' lain pada fasilitas & tanggal sama yang waktunya beririsan:
     * mulai < selesai_lain AND selesai > mulai_lain.
     */
    public function conflicts(int $facilityId, string $date, string $start, string $end, ?int $ignoreId = null)
    {
        return FacilitySchedule::with('event')
            ->where('facility_id', $facilityId)
            ->whereDate('use_date', $date)
            ->where('status', 'scheduled')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->get();
    }

    public function hasConflict(int $facilityId, string $date, string $start, string $end, ?int $ignoreId = null): bool
    {
        return $this->conflicts($facilityId, $date, $start, $end, $ignoreId)->isNotEmpty();
    }

    /** Buat / ubah jadwal dalam transaksi + kunci baris fasilitas agar dua admin tidak menyisip bersamaan. */
    public function save(array $data, int $campusId, int $userId, ?FacilitySchedule $schedule = null): FacilitySchedule
    {
        return DB::transaction(function () use ($data, $campusId, $userId, $schedule) {
            $facility = Facility::where('campus_id', $campusId)->lockForUpdate()->findOrFail($data['facility_id']);

            if ($facility->status !== 'available') {
                throw ValidationException::withMessages(['facility_id' => 'Fasilitas sedang tidak tersedia ('.Facility::STATUSES[$facility->status].').']);
            }

            if (! empty($data['event_id'])) {
                $event = Event::where('campus_id', $campusId)->find($data['event_id']);
                if (! $event || in_array($event->status, ['cancelled', 'completed'], true)) {
                    throw ValidationException::withMessages(['event_id' => 'Event tidak valid atau sudah selesai/dibatalkan.']);
                }
                if ($facility->capacity < $event->quota) {
                    throw ValidationException::withMessages(['facility_id' => "Kapasitas fasilitas ({$facility->capacity}) kurang dari kuota event ({$event->quota})."]);
                }
            }

            $conf = $this->conflicts($facility->id, $data['use_date'], $data['start_time'], $data['end_time'], $schedule?->id);
            if ($conf->isNotEmpty()) {
                $c = $conf->first();
                throw ValidationException::withMessages(['start_time' => sprintf(
                    'Benturan jadwal: %s sudah dipakai untuk "%s" pada %s–%s.',
                    $facility->name, $c->title, substr($c->start_time, 0, 5), substr($c->end_time, 0, 5)
                )]);
            }

            $payload = [
                'campus_id' => $campusId, 'facility_id' => $facility->id, 'event_id' => $data['event_id'] ?? null,
                'title' => $data['title'], 'use_date' => $data['use_date'], 'start_time' => $data['start_time'],
                'end_time' => $data['end_time'], 'notes' => $data['notes'] ?? null,
            ];

            if ($schedule) { $schedule->update($payload); return $schedule; }

            return FacilitySchedule::create($payload + ['created_by' => $userId, 'status' => 'scheduled']);
        });
    }
}
