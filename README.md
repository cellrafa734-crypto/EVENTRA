# EVENTRA — Sistem Manajemen Event dan Fasilitas Kampus

**Kelompok:** ST.Pixel  
**Anggota:** Tatia Alza (24105111030), Syifaul Amelia (2410511109)

**GitHub:** Tatia Alza (cellrafa734-crypto), Syifaul Amelia (ameliasyifaul55315-beep)

EVENTRA adalah aplikasi web untuk mengelola event dan fasilitas kampus dalam satu sistem multi-kampus. Repository ini menyatukan source aplikasi Laravel dengan dokumentasi tugas besar. Aplikasi belum memiliki URL hosting. Repository GitHub bersama berada di https://github.com/cellrafa734-crypto/EVENTRA.

## Isi repository

- `01_Analisis_Kebutuhan` sampai `07_Laporan_Akhir`: dokumentasi dan aset pengumpulan.
- `04_Pengembangan_Aplikasi/Source_Code`: root proyek Laravel yang sebenarnya. Jalankan Composer, Artisan, dan npm dari folder ini.
- `07_Laporan_Akhir/MANIFEST_PAKET.txt`: daftar file paket.

Source repository berisi migration dan seeder, bukan salinan database produksi. File `.env`, `vendor`, `node_modules`, file database lokal, dan upload pengguna tidak disertakan.

## Cara kerja sistem

Browser mengakses route Laravel. Middleware memeriksa sesi login, status akun dan kampus, serta role. Controller memvalidasi permintaan dan menggunakan model Eloquent untuk membaca atau menyimpan data MySQL. Tampilan dirender dengan Blade; CSS dan JavaScript dibangun melalui Vite. Poster dan foto fasilitas disimpan pada disk `public`, sementara dokumen identitas kampus disimpan di disk `local` dan dilayani melalui route terproteksi Super Admin.

Migration aplikasi membuat tabel `campuses`, `users`, `event_categories`, `events`, `event_registrations`, `facilities`, `facility_schedules`, dan `notifications`. Migration Laravel juga menyediakan tabel cache, queue, sesi, dan reset password.

## Role dan hak akses

| Role | Fitur utama |
|---|---|
| **Super Admin** | Mengelola dan memverifikasi pendaftaran kampus, melihat dokumen kampus melalui halaman terproteksi, mengelola kategori dan admin kampus, melihat event lintas kampus, serta membuka laporan dan ekspor. |
| **Admin Kampus** | Mengelola profil kampus dan mahasiswa; membuat, mengubah, menerbitkan, atau membatalkan event; mengelola peserta; mengelola kategori, fasilitas, jadwal, kalender, laporan, dan ekspor kampusnya. Akses kampus menunggu persetujuan Super Admin. |
| **Mahasiswa** | Melihat event dan fasilitas publik, mendaftar atau membatalkan pendaftaran event sesuai aturan aplikasi, melihat tiket dan kalender, serta mengelola profil dan notifikasi. Pendaftaran mahasiswa memilih kampus yang sudah disetujui. |

Tidak ditemukan role dosen pada implementasi saat ini. Route dashboard tiap role memakai middleware otorisasi; pengguna tanpa hak akses mendapat respons terlarang.

## Alur penggunaan

1. Pengunjung dapat membuka beranda, daftar/detail event, halaman fasilitas, dan informasi tentang EVENTRA.
2. Admin kampus mendaftarkan kampus dan mengunggah dokumen identitas. Status kampus menunggu pemeriksaan; dokumen disimpan privat.
3. Super Admin menyetujui atau menolak pendaftaran kampus. Persetujuan mengaktifkan akun Admin Kampus.
4. Mahasiswa mendaftar dengan memilih kampus yang sudah disetujui, lalu masuk melalui halaman login.
5. Admin Kampus mengelola event, peserta, fasilitas, dan jadwal. Mahasiswa mencari event dan mendaftar; beberapa event dapat meminta persetujuan admin.
6. Status event disinkronkan oleh middleware saat halaman web diakses dan oleh scheduler melalui perintah `eventra:sync-status`.

## Persyaratan teknologi

- **PHP:** `^8.4.1` sesuai `composer.json` dan `composer.lock` proyek (PHP 8.4.1 atau versi 8.x setelahnya; tidak mencakup PHP 9).
- **Ekstensi PHP:** kebutuhan Laravel mencakup Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer, dan XML. Lockfile juga memeriksa ekstensi seperti iconv, JSON, libxml, Phar, dan XMLWriter. Untuk MySQL, aktifkan driver `pdo_mysql`.
- **Database:** MySQL/MariaDB dengan akses membuat/mengubah tabel; konfigurasi aplikasi menggunakan koneksi MySQL dan charset `utf8mb4`.
- **Composer:** gunakan `composer.lock` agar versi dependency PHP konsisten.
- **Node.js dan npm:** Vite 7 dipakai dalam build; Vite 7 memerlukan Node.js `20.19+` atau `22.12+`. `package-lock.json` tersedia untuk instalasi npm yang terkunci.
- **Web server:** Apache dengan `mod_rewrite` atau Nginx yang mengarahkan permintaan ke `public/index.php`.
- **HTTPS, SMTP, cron/scheduler, dan storage persisten** dibutuhkan untuk deployment dengan fitur produksi lengkap.

## Menjalankan secara lokal

Perintah berikut ditujukan untuk lingkungan development. Jalankan dari root aplikasi Laravel, bukan dari root repository:

```powershell
cd .\04_Pengembangan_Aplikasi\Source_Code
composer install
Copy-Item .env.example .env
```

Edit `.env` lokal (jangan memasukkan file ini ke Git) dan isi koneksi database MySQL yang benar, misalnya:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<nama_database_lokal>
DB_USERNAME=<pengguna_mysql>
DB_PASSWORD=<kata_sandi_mysql>
```

Buat database kosong ber-charset `utf8mb4`, lalu lanjutkan:

```powershell
php artisan key:generate
npm ci
npm run build
php artisan eventra:install
php artisan serve
```

Buka `http://127.0.0.1:8000`. Perintah `npm run build` menjalankan skrip yang menyalin font, ikon, Chart.js, dan library Three.js ke aset publik lokal, lalu membangun berkas Vite.

`php artisan eventra:install` membuat database MySQL jika akun database memiliki izin, menjalankan migration dan seeder demo, serta membuat storage link. **Gunakan hanya pada database development baru/kosong.** Perintah ini memiliki opsi `--fresh` yang menjalankan `migrate:fresh` dan menghapus tabel. Jangan jalankan opsi itu pada database berisi data. Hindari `composer setup` untuk database yang sudah dipakai karena script setup proyek juga memanggil `eventra:install`.

Untuk database lokal yang sudah ada dan tidak ingin diisi data demo, buat tabel secara manual lalu jalankan `php artisan migrate` dan `php artisan storage:link`; jangan menjalankan seeder demo pada database tersebut. Database test PHPUnit dipaksa menggunakan SQLite `:memory:`.

### Akun demo

Akun demo belum disediakan atau diverifikasi pada repository ini: tidak ada database berisi akun yang ikut dikemas dan database aktif tidak diperiksa. Source memiliki seeder development yang membuat kampus, mahasiswa, dan akun contoh dengan kata sandi bersama yang lemah. Demi keamanan, kredensial tersebut tidak dipublikasikan di README. Gunakan seeder hanya pada database lokal kosong/terisolasi, jangan pada production, lalu ganti kata sandi sebelum demo yang dapat diakses orang lain.
## Panduan deployment dan status kesiapan

Source Laravel tersimpan di `04_Pengembangan_Aplikasi/Source_Code`. Saat membuat aplikasi hosting, atur working/project directory ke folder tersebut dan document root ke subfolder `public`. Jangan arahkan document root ke root repository atau root aplikasi karena dapat membuka file konfigurasi. `public/.htaccess` tersedia untuk Apache; Nginx perlu konfigurasi `try_files` menuju `public/index.php`.

Gambaran langkah deployment setelah hosting dipilih:

1. Pastikan hosting mendukung PHP 8.4.1+, ekstensi yang diperlukan, MySQL/MariaDB, Composer, serta Node.js 20.19+ atau 22.12+ untuk build.
2. Clone repository, pilih working directory `04_Pengembangan_Aplikasi/Source_Code`, jalankan `composer install --no-dev --optimize-autoloader`, `npm ci`, dan `npm run build` pada proses build/deploy.
3. Atur environment variables di panel hosting: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS final, `APP_KEY` yang aman dan persisten, konfigurasi MySQL, session/cache/queue, filesystem, dan SMTP. Jangan upload `.env` ke repository.
4. Buat database kosong melalui panel hosting. Jalankan `php artisan migrate --force` setelah backup dan rencana rollback tersedia.
5. Jangan jalankan `eventra:install` atau `DatabaseSeeder` pada production. Keduanya memanggil `DemoDataSeeder` yang membuat data dan password contoh. Seeder `SuperAdminSeeder` hanya akan membuat akun production jika rahasia `SUPERADMIN_PASSWORD` tersedia dari environment; siapkan proses bootstrap admin yang aman sebelum membuka aplikasi.
6. Pastikan proses PHP dapat menulis ke `storage` dan `bootstrap/cache`. Repository pengumpulan tidak memuat direktori `storage` runtime; folder runtime perlu dibuat saat deploy dan disimpan pada disk persisten.
7. Jalankan `php artisan storage:link` untuk poster/foto pada disk publik. Dokumen identitas kampus memakai disk privat dan harus tetap di luar document root. Jika hosting memakai filesystem sementara, atur persistent storage atau ubah integrasi disk secara teruji; konfigurasi disk `s3` tersedia, tetapi controller upload saat ini memilih disk `local` dan `public` secara eksplisit.
8. Atur SMTP agar email reset password benar-benar terkirim. `.env.example` memakai `MAIL_MAILER=log`; dengan pengaturan itu tautan reset dicatat ke log, bukan dikirim ke alamat email.
9. Pasang scheduler hosting untuk menjalankan `php artisan schedule:run` setiap menit. Jadwal aplikasi menjalankan `eventra:sync-status` setiap menit. Saat berjalan lokal, gunakan `php artisan schedule:work`.
10. Uji login dan akses per role, pendaftaran/persetujuan kampus, event, pendaftaran mahasiswa, fasilitas, upload privat/publik, email reset, HTTPS, backup database/file, dan kesehatan endpoint `/up` sebelum rilis.

Belum ada file Docker/Compose, Procfile, konfigurasi Nginx, pipeline deployment, atau storage persisten yang disertakan. Deployment belum dilakukan dan kesiapan hosting tertentu belum diverifikasi. Untuk aplikasi dengan dokumen kampus privat dan upload yang harus bertahan, pilih VPS/managed Laravel hosting yang menyediakan MySQL, cron/scheduler, document root yang dapat diarahkan, HTTPS, dan disk persisten. Laravel Cloud juga layak dievaluasi: dokumentasinya menyebut dukungan PHP 8.2–8.5, MySQL, object storage, penjadwalan, serta repository monorepo; EVENTRA tetap perlu pengaturan working directory dan penyesuaian integrasi file storage sebelum digunakan di sana ([deployment Laravel](https://laravel.com/framework/docs/12.x/deployment), [Laravel Cloud deployment](https://laravel.com/cloud/deploy-a-laravel-app), [Laravel Cloud resources](https://laravel.com/cloud/app-resources)).

### Scheduler, queue, dan email

- Scheduler wajib dijalankan oleh cron/fitur scheduler hosting agar sinkronisasi status setiap menit berjalan konsisten.
- Konfigurasi queue bawaan menggunakan database, tetapi tidak ditemukan job class yang mengimplementasikan `ShouldQueue`. Worker queue belum menjadi kebutuhan fitur saat ini; jika pengiriman/pekerjaan diubah menjadi asynchronous, tambahkan worker dan pemantauan failed jobs.
- Reset password memanggil mailer. Atur SMTP dari panel environment hosting; `MAIL_MAILER=log` hanya cocok untuk development/debugging.

### Storage dan privasi file

- Poster event dan foto fasilitas memakai disk `public`, umumnya melalui symlink `public/storage` dari `php artisan storage:link`.
- Dokumen identitas kampus menggunakan disk `local` privat dan dikirim melalui controller yang memerlukan role Super Admin. Jangan memindahkan dokumen ini ke folder publik.
- Backup rutin harus mencakup MySQL dan file upload pada disk persisten. S3-compatible storage memerlukan konfigurasi dan penyesuaian alur disk; uji kembali pembatasan akses dokumen setelah perubahan.

### PWA dan offline

Pemeriksaan source tidak menemukan service worker, web app manifest, Workbox, atau mekanisme cache/offline. EVENTRA memerlukan koneksi server dan database untuk login, data, formulir, pendaftaran, serta dashboard. Aplikasi belum mendukung penggunaan penuh atau membuka ulang halaman secara offline.

## Pengujian dan kesehatan aplikasi

Jalankan test dari folder Laravel:

```powershell
php artisan test
```

Konfigurasi PHPUnit repository menetapkan `APP_ENV=testing`, SQLite `:memory:`, cache dan session array. Route health yang disediakan Laravel adalah `/up`. Test perlu dijalankan pada lingkungan yang sudah menginstal dependency Composer.

## Catatan keamanan

- Jangan commit `.env`, kata sandi database, `APP_KEY`, SMTP/API credentials, file upload privat, dump SQL, atau database SQLite.
- Jangan menjalankan seeder demo pada production. Kata sandi demo lemah dan ditujukan hanya untuk database lokal baru.
- Set `APP_DEBUG=false` dan gunakan HTTPS pada production. Pastikan reverse proxy hosting menyampaikan header HTTPS/IP dengan benar; konfigurasi trusted proxy perlu disesuaikan dan diverifikasi untuk platform yang dipilih.
- Jangan mengubah `APP_KEY` pada deployment yang sudah berjalan tanpa rencana, karena enkripsi dan sesi yang ada dapat terdampak.



