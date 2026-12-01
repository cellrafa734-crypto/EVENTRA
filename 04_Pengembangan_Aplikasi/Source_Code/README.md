# EVENTRA — Platform Pengelolaan Event dan Fasilitas Kampus

EVENTRA adalah aplikasi web Laravel untuk mengelola kegiatan dan fasilitas kampus. Sistem menerapkan tiga peran: Super Admin, Admin Kampus, dan Mahasiswa. Teknologi utama: PHP 8.4.1+, Laravel 12, MySQL/MariaDB, Blade, dan Vite.

## Tim EVENTRA

- Tatia Alza (NIM: 24105111030) - GitHub: cellrafa734-crypto
- Syifaul Amelia (NIM: 2410511109) - GitHub: ameliasyifaul55315-beep

## Menjalankan lokal

Persyaratan: PHP 8.4.1+ dengan `pdo_mysql`, Composer, MySQL/MariaDB, Node.js/npm, dan Git (opsional).

1. Salin `.env.example` menjadi `.env`, atur koneksi MySQL lokal, lalu jalankan `composer install`.
2. Buat database kosong `eventra` dengan charset `utf8mb4`.
3. Jalankan `php artisan key:generate`.
4. Untuk schema saja: `php artisan eventra:install`. Untuk data demo lokal pada database aplikasi yang benar-benar baru dan kosong: `php artisan eventra:install --seed-demo`. Installer tidak menghapus tabel; seeder demo menolak database yang sudah berisi data aplikasi.
5. Jalankan `npm ci`, `npm run build`, lalu `php artisan serve`.

Akun fixture demo yang dibuat seeder hanya untuk lingkungan lokal. Jangan gunakan akun atau password demo untuk production. Tidak ada akun demo production yang disediakan.

## Penggunaan

Pengunjung dapat melihat halaman publik. Pengguna mendaftar dan masuk sesuai alur role. Pendaftaran kampus ditinjau Super Admin; setelah kampus disetujui, Admin Kampus mengelola event dan fasilitas. Mahasiswa dari kampus yang sesuai dapat melihat dan mendaftar event. Dokumen identitas kampus disimpan privat dan hanya diberikan melalui route terotorisasi.

## Peran

- **Super Admin:** meninjau pendaftaran kampus dan mengelola data lintas kampus sesuai otorisasi aplikasi.
- **Admin Kampus:** mengelola event, pendaftaran peserta, fasilitas, jadwal, dan laporan kampusnya.
- **Mahasiswa:** melihat event dan menggunakan fitur registrasi yang tersedia untuk kampusnya.

Hak akses rinci diterapkan melalui route middleware dan controller; lihat `routes/web.php` dan `app/Http/Controllers`.

## Teknologi dan aset

Aset frontend dibangun dengan Vite. Perintah build: `npm ci` lalu `npm run build`. Gunakan versi PHP di atas serta ekstensi yang diwajibkan Laravel 12. Konfigurasi koneksi mendukung variabel `DB_*` dan URL koneksi Laravel yang disediakan environment.

## Database dan seed

Buat database terlebih dahulu, lalu `php artisan migrate`. Installer lokal `php artisan eventra:install --seed-demo` hanya menerima database kosong dan tidak memiliki opsi reset `--fresh`. `DatabaseSeeder` dan data demo ditolak dalam production. Jangan menjalankan seeder demo pada database berisi data.

## Deployment

Panduan environment, storage privat/publik, SMTP, cron, permission, document root, dan urutan rilis ada di [`DEPLOYMENT-PRODUCTION.md`](DEPLOYMENT-PRODUCTION.md). Production perlu HTTPS, `APP_DEBUG=false`, `APP_KEY` tetap dan rahasia, MySQL, penyimpanan persisten, cron, serta SMTP untuk reset password. Arahkan document root ke folder `public`.

## Offline/PWA

EVENTRA adalah aplikasi Laravel yang membutuhkan server dan koneksi untuk autentikasi serta data. Saat ini tidak dijanjikan dukungan penuh offline/PWA; halaman dinamis dan tindakan database tidak dapat diandalkan tanpa koneksi.

## Catatan verifikasi

Uji otomatis maupun deployment tidak dijalankan hanya dengan membaca panduan ini. Lihat laporan pengujian di folder pengumpulan untuk hasil dan batas cakupan yang sudah tercatat.
