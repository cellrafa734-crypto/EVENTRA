<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilitySchedule extends Model
{
    protected $fillable = ['campus_id', 'facility_id', 'event_id', 'created_by', 'title', 'use_date', 'start_time', 'end_time', 'status', 'notes'];
    protected $casts = ['use_date' => 'date'];

    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function facility(): BelongsTo { return $this->belongsTo(Facility::class); }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
