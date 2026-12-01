<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class SuperAdminSeeder extends Seeder
{
    /** Creates one initial Super Admin without changing an existing account. */
    public function run(): void
    {
        $isProduction = app()->environment('production');
        $email = trim((string) config('eventra.super_admin.email'));
        $name = trim((string) config('eventra.super_admin.name'));
        $password = (string) config('eventra.super_admin.password');

        if (! $isProduction) {
            $email = $email !== '' ? $email : 'superadmin@eventra.test';
            $name = $name !== '' ? $name : 'Super Admin EVENTRA';
            $password = $password !== '' ? $password : 'Eventra123';
        } else {
            if ($email === '' || $name === '' || $password === '') {
                throw new LogicException('Set SUPERADMIN_EMAIL, SUPERADMIN_NAME, and SUPERADMIN_PASSWORD in the production environment before running this seeder.');
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new LogicException('SUPERADMIN_EMAIL must be a valid email address.');
            }

            if (! $this->isStrongPassword($password)) {
                throw new LogicException('SUPERADMIN_PASSWORD must be at least 16 characters and include upper/lowercase letters, a number, and a symbol.');
            }
        }

        $existing = User::where('email', $email)->first();
        if ($existing) {
            if (! $existing->isSuperAdmin()) {
                throw new LogicException('SUPERADMIN_EMAIL is already assigned to a non-Super Admin. No account was changed.');
            }

            $this->command?->info('The configured Super Admin already exists; no account was changed.');

            return;
        }

        if ($isProduction && User::where('role', User::ROLE_SUPER_ADMIN)->exists()) {
            $this->command?->warn('A Super Admin already exists; no additional account was created.');

            return;
        }

        if (User::where('username', 'superadmin')->exists()) {
            throw new LogicException('The username superadmin is already in use. No account was changed.');
        }

        User::create([
            'email' => $email,
            'name' => $name,
            'username' => 'superadmin',
            'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN,
            'campus_id' => null,
            'is_active' => true,
        ]);

        $this->command?->info('Initial Super Admin created. Its password was not displayed.');
    }

    private function isStrongPassword(string $password): bool
    {
        return mb_strlen($password) >= 16
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1
            && preg_match('/[^A-Za-z0-9]/', $password) === 1;
    }
}
