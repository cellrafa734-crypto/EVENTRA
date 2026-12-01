<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_KAMPUS = 'admin_kampus';
    public const ROLE_MAHASISWA = 'mahasiswa';
    public const ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN_KAMPUS, self::ROLE_MAHASISWA];

    protected $fillable = ['campus_id', 'name', 'email', 'username', 'password', 'role', 'nim', 'study_program', 'phone', 'is_active'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function campus(): BelongsTo { return $this->belongsTo(Campus::class); }
    public function registrations(): HasMany { return $this->hasMany(EventRegistration::class); }
    public function appNotifications(): HasMany { return $this->hasMany(AppNotification::class); }

    public function isSuperAdmin(): bool { return $this->role === self::ROLE_SUPER_ADMIN; }
    public function isAdminKampus(): bool { return $this->role === self::ROLE_ADMIN_KAMPUS; }
    public function isMahasiswa(): bool { return $this->role === self::ROLE_MAHASISWA; }

    public function roleLabel(): string
    {
        return ['super_admin' => 'Super Admin', 'admin_kampus' => 'Admin Kampus', 'mahasiswa' => 'Mahasiswa'][$this->role] ?? $this->role;
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'super.dashboard',
            self::ROLE_ADMIN_KAMPUS => 'admin.dashboard',
            default => 'student.dashboard',
        };
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }
}
