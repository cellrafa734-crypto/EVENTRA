<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /** Akun Super Admin awal. GANTI kata sandi sebelum dipakai di lingkungan nyata. */
    public function run(): void
    {
        $email = 'superadmin@eventra.test';

        // Seeding must never overwrite credentials for an existing Super Admin.
        if (User::where('email', $email)->exists()) {
            return;
        }

        $password = env('SUPERADMIN_PASSWORD');
        if (app()->environment('production') && blank($password)) {
            $this->command?->warn('Super Admin tidak dibuat: set SUPERADMIN_PASSWORD lewat environment untuk akun baru.');
            return;
        }

        User::create([
            'email' => $email,
            'name' => 'Super Admin EVENTRA', 'username' => 'superadmin', 'password' => $password ?: 'Eventra123',
            'role' => 'super_admin', 'campus_id' => null, 'is_active' => true,
        ]);
    }
}
