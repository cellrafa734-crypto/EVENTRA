# Menjalankan EVENTRA di VS Code

Prasyarat: PHP 8.2+ (ekstensi pdo_mysql, mbstring, openssl, fileinfo, gd/exif opsional), Composer, MySQL/MariaDB. Cara termudah: Laragon (sudah memuat semuanya).

1. Buka folder ini di VS Code (File > Open Folder). Terima rekomendasi ekstensi.
2. Nyalakan MySQL (Laragon: Start All).
3. Buka terminal VS Code (gunakan terminal Laragon bila `php`/`composer` tidak dikenali), lalu:
   - Windows: `setup.bat`
   - Linux/Mac: `./setup.sh`
   Skrip ini menjalankan composer install, membuat `.env`, key, membuat database `eventra`, migrasi, data demo, dan storage:link.
   (Bila MySQL Anda memakai password, ubah `DB_PASSWORD` di `.env` lalu jalankan `php artisan eventra:install`.)
4. Jalankan server: `php artisan serve` (atau Terminal > Run Build Task). Buka http://127.0.0.1:8000
5. Database: ekstensi SQLTools sudah dikonfigurasi (`.vscode/settings.json`), atau gunakan HeidiSQL/phpMyAdmin Laragon. Skema SQL juga ada di `Database/`.

Akun demo (kata sandi `Eventra123`): superadmin@eventra.test (login `/super-admin/login`), admin.unad@eventra.test, aditya.pratama@unad.mhs.test.

Reset data demo: `php artisan eventra:install --fresh`. Tes: `php artisan test` (belum pernah dijalankan oleh pengembang; hasil Black Box ada di folder 05).
