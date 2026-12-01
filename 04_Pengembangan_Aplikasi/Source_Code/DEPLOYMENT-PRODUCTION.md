# Panduan Deployment Production EVENTRA

Dokumen ini berlaku untuk folder `04_Pengembangan_Aplikasi/Source_Code`. Tidak ada kredensial production yang disimpan di repository. Isi nilai rahasia melalui environment variable/panel hosting, bukan ke Git.

## Persyaratan dan environment

- PHP **8.4.1 atau lebih baru** dengan ekstensi yang diwajibkan Laravel 12 dan `pdo_mysql`; verifikasi ekstensi pada paket hosting.
- MySQL/MariaDB yang kompatibel dan database yang sudah dibuat oleh panel hosting. Gunakan charset `utf8mb4`.
- Composer 2 untuk dependency production. Node.js/npm hanya dibutuhkan saat membangun aset jika artefak `public/build` belum tersedia.
- HTTPS aktif, direktori `storage` persisten, akses tulis untuk user PHP ke `storage` dan `bootstrap/cache`, dan cron yang berjalan.
- Document root domain harus menunjuk ke folder `Source_Code/public`, bukan root proyek.

Set minimum environment secara aman melalui panel hosting:

```dotenv
APP_NAME=EVENTRA
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMAIN-ANDA
APP_KEY=BASE64_KEY_UNIK_YANG_DIBUAT_SECARA_AMAN
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=HOST_DATABASE_DARI_HOSTING
DB_PORT=3306
DB_DATABASE=NAMA_DATABASE_DARI_HOSTING
DB_USERNAME=USER_DATABASE_DARI_HOSTING
DB_PASSWORD=PASSWORD_DATABASE_DARI_HOSTING

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=smtp
MAIL_HOST=HOST_SMTP
MAIL_PORT=587
MAIL_USERNAME=USER_SMTP
MAIL_PASSWORD=PASSWORD_SMTP
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS=ALAMAT_EMAIL_YANG_DIVERIFIKASI
MAIL_FROM_NAME=EVENTRA
```

Nilai di atas adalah nama variabel/contoh format saja, bukan kredensial untuk disalin apa adanya. Buat `APP_KEY` satu kali untuk environment ini dan pertahankan nilainya saat rilis; jangan jalankan `key:generate` pada aplikasi yang sudah menyimpan data. `DB_URL`/`DATABASE_URL` juga didukung oleh konfigurasi Laravel proyek bila hosting hanya memberi URL koneksi; jangan isi URL contoh.

Untuk membuat Super Admin pertama, isi `SUPERADMIN_EMAIL`, `SUPERADMIN_NAME`, dan `SUPERADMIN_PASSWORD` di secret manager/panel environment **hanya saat memang membuat akun awal**. Password minimal 16 karakter dan harus mengandung huruf besar, huruf kecil, angka, serta simbol. Jangan tulis password di terminal yang tersimpan, dokumentasi, atau Git. Seeder tidak mengubah akun lama; bila sudah ada Super Admin, ia tidak membuat akun tambahan. Sesudah akun awal tersedia, hapus nilai seeder dari environment hosting.

`TRUSTED_PROXIES` opsional. Isi hanya dengan IP/CIDR proxy yang diberikan secara resmi oleh hosting, dipisahkan koma. Kosongkan bila aplikasi menerima koneksi langsung. Wildcard `*` ditolak karena mempercayai proxy secara luas dapat membuat deteksi HTTPS/IP klien tidak aman.

## Penyimpanan file dan privasi

- Poster event dan foto fasilitas menggunakan disk `public` di `storage/app/public`; tautan publik dilayani melalui `public/storage`.
- Dokumen identitas kampus menggunakan disk `local` di `storage/app/private`. Dokumen dilayani oleh route controller berotorisasi, jangan pindahkan ke `public` atau buat tautan publik.
- `storage/app` harus berada di penyimpanan persisten saat deploy dan backup. Bila platform memakai container ephemeral, pasang persistent volume pada `storage` atau gunakan layanan object storage setelah kompatibilitas dan privasi akses privat diverifikasi.
- Jalankan `php artisan storage:link` sekali setelah rilis jika symlink belum ada dan hosting mengizinkannya. Jika shared hosting melarang symlink, minta solusi document root/link yang didukung provider; jangan menyalin dokumen private ke `public`.
- Siapkan folder dengan `sh scripts/prepare-runtime-dirs.sh`. Atur owner/group dan permission minimum yang sesuai panel hosting agar user PHP dapat menulis; jangan memberi permission `777`.

## Prosedur rilis yang aman

Jalankan dari folder `Source_Code`, dengan backup database dan berkas tersimpan, environment production sudah diatur, dan koneksi database telah diverifikasi. Perintah ini tidak menjalankan seeder demo:

```sh
sh scripts/prepare-runtime-dirs.sh
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan storage:link
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Bila aset production sudah dibangun di pipeline dan disertakan dalam artefak, langkah Node dapat dilakukan pada pipeline, bukan server. `npm ci` dan `npm run build` hanya menyentuh dependency/artefak frontend.

Migrasi production tetap perlu ditinjau sebelum rilis dan backup harus tersedia. `migrate --force` menjalankan migration yang tertunda; jangan jalankan jika migration yang akan diterapkan belum diperiksa. Installer `eventra:install` tidak memiliki opsi `--fresh`, tidak menjalankan migration dengan `--seed`, dan di production meminta database yang telah disediakan hosting. Jangan menjalankan `--seed-demo`, `DatabaseSeeder`, atau `DemoDataSeeder` di production.

Pembuatan Super Admin awal adalah tindakan terpisah dan opsional setelah schema tersedia. Jika diperlukan, isi tiga variabel `SUPERADMIN_*` melalui panel secret **sebelum `config:cache` dibuat**. Setelah migration, dan sebelum cache konfigurasi, periksa dahulu bahwa production belum mempunyai Super Admin lalu jalankan hanya:

```sh
php artisan db:seed --class='Database\Seeders\SuperAdminSeeder' --force
```

Hapus secret tersebut dari konfigurasi setelah akun awal dibuat, lalu jalankan kembali `php artisan config:cache`. Jangan pakai `db:seed` tanpa class atau skrip setup lokal (`setup.bat`, `setup.sh`, maupun `composer setup`) di production. Skrip tersebut menolak `APP_ENV=production`; gunakan hanya prosedur deployment pada dokumen ini.

## Scheduler dan email

Tambahkan cron melalui panel hosting agar Laravel scheduler berjalan setiap menit:

```cron
* * * * * cd /PATH/ABSOLUT/Source_Code && php artisan schedule:run >> /dev/null 2>&1
```

Ganti path dan perintah PHP sesuai lokasi serta versi CLI dari provider. Scheduler proyek menjalankan `eventra:sync-status` setiap menit. Aplikasi juga memiliki sinkronisasi status saat halaman diakses; cron diperlukan agar pembaruan terjadwal tidak bergantung pada pengunjung.

Fitur reset password memerlukan SMTP yang benar-benar aktif, alamat pengirim yang diizinkan provider, dan konfigurasi host/port/TLS/akun dari provider. `MAIL_MAILER=log` hanya mencatat pesan ke log, sehingga bukan pengiriman email production. Uji email reset melalui akun yang dikendalikan tim sebelum rilis.

## Batasan yang perlu diperiksa pada hosting

Pastikan provider mendukung PHP 8.4.1+, ekstensi Laravel, Composer/artefak Composer, cron per menit, symlink (atau solusi setara untuk `public/storage`), HTTPS, persistent storage, dan MySQL. Jika hosting tidak menyediakan Node, build aset di komputer/CI yang cocok dan unggah hasil `public/build` bersama rilis. Konfirmasi nilai trusted proxy, SMTP, permission, document root, backup, serta kebijakan file privat kepada provider; nilainya berbeda-beda dan tidak boleh ditebak.

Tidak ada migrasi, seeder, atau deployment yang dijalankan saat menulis panduan ini.
