<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class EventraInstall extends Command
{
    protected $signature = 'eventra:install {--fresh : Hapus semua tabel lalu isi ulang}';
    protected $description = 'Membuat database (jika belum ada), migrasi, data awal/demo, dan storage:link';

    public function handle(): int
    {
        $c = config('database.connections.mysql');
        $db = $c['database'];
        try {
            $pdo = new \PDO("mysql:host={$c['host']};port={$c['port']}", $c['username'], $c['password'] ?? '');
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.str_replace('`', '', $db).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $this->info("Database '{$db}' siap.");
        } catch (\Throwable $e) {
            $this->error('Tidak dapat terhubung ke MySQL: '.$e->getMessage());
            $this->line('Pastikan MySQL menyala (Laragon: Start All) dan DB_USERNAME/DB_PASSWORD di .env benar.');
            return self::FAILURE;
        }
        $this->call($this->option('fresh') ? 'migrate:fresh' : 'migrate', ['--force' => true, '--seed' => true]);
        if (! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }
        $this->newLine();
        $this->info('Selesai. Jalankan: php artisan serve  lalu buka http://127.0.0.1:8000');
        $this->line('Akun demo: superadmin@eventra.test (/super-admin/login), admin.unad@eventra.test, aditya.pratama@unad.mhs.test | Kata sandi: Eventra123');
        return self::SUCCESS;
    }
}
