# Menjalankan EVENTRA di VS Code

Persyaratan: PHP 8.4.1+ (termasuk ekstensi PDO MySQL dan ekstensi yang diwajibkan Laravel 12), Composer, MySQL/MariaDB, Node.js, dan npm.

1. Buka folder `Source_Code` di VS Code dan nyalakan MySQL lokal.
2. Jalankan `composer install`, salin `.env.example` menjadi `.env`, lalu sesuaikan `DB_*` dengan database lokal yang kosong.
3. Jalankan `php artisan key:generate`.
4. Untuk schema saja gunakan `php artisan eventra:install`. Untuk fixture demo lokal pada database baru/kosong, gunakan `php artisan eventra:install --seed-demo`. Seeder menolak database yang sudah berisi data aplikasi. Perintah tidak menghapus tabel dan tidak memiliki opsi `--fresh`.
5. Jalankan `npm ci`, `npm run build`, lalu `php artisan serve` dan buka alamat yang ditampilkan.

Untuk production, jangan memakai setup lokal atau data demo. Ikuti [`DEPLOYMENT-PRODUCTION.md`](DEPLOYMENT-PRODUCTION.md). Jangan menjalankan `migrate:fresh`, `db:wipe`, atau seeder demo pada database production.

Akun demo hanya fixture lokal yang berasal dari seeder. Jangan gunakan di production. Pemeriksaan/pengujian otomatis harus dilakukan terpisah sesuai laporan pengujian.
