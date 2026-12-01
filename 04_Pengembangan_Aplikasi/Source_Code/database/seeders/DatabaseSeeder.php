<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

class DatabaseSeeder extends Seeder
{
    private const APPLICATION_TABLES = [
        'campuses', 'users', 'event_categories', 'events', 'event_registrations',
        'facilities', 'facility_schedules', 'notifications',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('The demo DatabaseSeeder is disabled in production. Seed only the named production seeder you intend to run.');
        }

        foreach (self::APPLICATION_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new LogicException('Demo seeders require an empty application database. No demo data was written.');
            }
        }

        $this->call([SuperAdminSeeder::class, CategorySeeder::class, DemoDataSeeder::class]);
    }
}
