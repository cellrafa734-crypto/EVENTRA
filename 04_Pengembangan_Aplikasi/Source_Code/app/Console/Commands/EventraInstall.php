<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Throwable;

class EventraInstall extends Command
{
    protected $signature = 'eventra:install {--seed-demo : Seed demo rows on a new, empty non-production database only}';
    protected $description = 'Prepare the database with migrations and the public storage link';

    private const APPLICATION_TABLES = [
        'campuses', 'users', 'event_categories', 'events', 'event_registrations',
        'facilities', 'facility_schedules', 'notifications',
    ];

    public function handle(): int
    {
        $isProduction = app()->environment('production');

        if ($isProduction && $this->option('seed-demo')) {
            $this->error('Demo seeding is disabled in production.');

            return self::FAILURE;
        }

        $connection = config('database.connections.mysql');
        $database = $connection['database'];

        if (! $isProduction) {
            try {
                $pdo = new PDO(
                    "mysql:host={$connection['host']};port={$connection['port']}",
                    $connection['username'],
                    $connection['password'] ?? '',
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
                );
                $quotedDatabase = str_replace('`', '', $database);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$quotedDatabase}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $this->info("Database '{$database}' is ready.");
            } catch (Throwable $exception) {
                $this->error('Could not prepare the local MySQL database. Check the local MySQL service and DB settings.');
                $this->line($exception->getMessage());

                return self::FAILURE;
            }
        } else {
            $this->info('Using the pre-provisioned production database; database creation is skipped.');
        }

        if ($this->option('seed-demo') && $this->applicationTablesContainRows()) {
            $this->error('Demo data was not seeded because this database already contains application rows. Use a new, empty local database.');

            return self::FAILURE;
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if ($this->option('seed-demo') && $this->call('db:seed', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (! file_exists(public_path('storage')) && $this->call('storage:link') !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info('Installation preparation completed. No tables were dropped.');
        $this->line('Start local development with: php artisan serve');

        return self::SUCCESS;
    }

    private function applicationTablesContainRows(): bool
    {
        foreach (self::APPLICATION_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                return true;
            }
        }

        return false;
    }
}
