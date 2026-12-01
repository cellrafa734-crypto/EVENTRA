<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventCategory extends Model
{
    protected $fillable = ['campus_id', 'name', 'slug', 'icon', 'description', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function events(): HasMany { return $this->hasMany(Event::class, 'category_id'); }

    /** Kategori yang dapat dipakai suatu kampus: global + milik kampus itu. */
    public function scopeUsableBy($q, int $campusId)
    {
        return $q->where('is_active', true)->where(fn ($w) => $w->whereNull('campus_id')->orWhere('campus_id', $campusId));
    }
    public function isGlobal(): bool { return $this->campus_id === null; }
}
