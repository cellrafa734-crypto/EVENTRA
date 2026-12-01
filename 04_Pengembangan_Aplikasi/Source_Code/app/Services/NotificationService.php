<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

class NotificationService
{
    public static function send(User|int $user, string $type, string $title, string $message, ?string $url = null): AppNotification
    {
        $u = $user instanceof User ? $user : User::findOrFail($user);

        return AppNotification::create([
            'user_id' => $u->id, 'campus_id' => $u->campus_id, 'type' => $type,
            'title' => $title, 'message' => $message, 'url' => $url,
        ]);
    }

    public static function toCampusAdmins(int $campusId, string $type, string $title, string $message, ?string $url = null): void
    {
        User::where('campus_id', $campusId)->where('role', 'admin_kampus')->get()
            ->each(fn ($a) => self::send($a, $type, $title, $message, $url));
    }

    public static function toSuperAdmins(string $type, string $title, string $message, ?string $url = null): void
    {
        User::where('role', 'super_admin')->get()->each(fn ($a) => self::send($a, $type, $title, $message, $url));
    }
}
