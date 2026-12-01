# EVENTRA — Event Management & Campus Facility Platform

Sistem informasi pengelolaan kegiatan dan fasilitas pendukung event kampus berbasis web (multi-kampus, tiga peran: Super Admin, Admin Kampus, Mahasiswa).
Tumpukan: PHP 8.2+, Laravel 12, MySQL, Blade, pola MVC. Tampilan: Strict Dark Theme (tanpa mode terang) dengan design tokens CSS di `public/assets/css/app.css`.

## Instalasi di Laragon (Windows)
1. Pasang Laragon (PHP 8.2+, MySQL, Composer). Salin folder `Source_Code` ke `C:\laragon\www\eventra`.
2. Buka Terminal Laragon pada folder tersebut lalu jalankan:
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Buat database `eventra` (HeidiSQL atau `mysql -u root -e "CREATE DATABASE eventra CHARACTER SET utf8mb4"`). Pastikan `DB_USERNAME`/`DB_PASSWORD` pada `.env` sesuai (bawaan Laragon: `root`, kosong).
4. Jalankan migrasi dan data demo, lalu tautan penyimpanan:
   ```
   php artisan migrate --seed
   php artisan storage:link
   ```
5. Jalankan: `php artisan serve` (http://127.0.0.1:8000) atau buka `http://eventra.test` melalui Laragon. Untuk status event otomatis, jalankan penjadwal: `php artisan schedule:work` (atau perintah `php artisan eventra:sync-status`; status juga disinkronkan saat halaman diakses).

Alternatif tanpa seeder: impor `Database/eventra_skema.sql` (skema) dan, bila diperlukan, `Database/eventra_data_demo.sql` (data demo).

## Akun demo (hanya untuk pengembangan; ganti sebelum penggunaan nyata)
| Peran | Akun | Kata sandi |
|---|---|---|
| Super Admin | superadmin@eventra.test (login di `/super-admin/login`) | Eventra123 |
| Admin Kampus | admin.unad@eventra.test, admin.itc@eventra.test | Eventra123 |
| Mahasiswa | aditya.pratama@unad.mhs.test | Eventra123 |

## Fitur terimplementasi
Login tiga peran, registrasi kampus (dokumen identitas privat) dan mahasiswa, lupa password; verifikasi kampus oleh Super Admin; CRUD event, poster, publikasi, pembatalan, status otomatis; pendaftaran dengan pencegahan ganda, kuota, persetujuan opsional, pembatalan (batas 24 jam), tiket digital, ekspor peserta CSV; CRUD fasilitas, penjadwalan dengan deteksi benturan (transaksi + penguncian baris), kalender; laporan dan ekspor CSV; notifikasi dalam aplikasi; isolasi data per kampus.

## Catatan jujur dan rencana
- "QR" pada tiket adalah pola deterministik bergaya QR, **bukan** QR standar yang dapat dipindai. Kehadiran dicatat manual oleh Admin Kampus.
- E-mail memakai driver `log` secara bawaan (tautan reset password tertulis di `storage/logs`); SMTP nyata belum dikonfigurasi.
- Berkas PHPUnit (`05_Pengujian_Sistem/Test_Case/phpunit_belum_dijalankan`) **belum pernah dijalankan**. Pengujian yang telah dijalankan adalah Black Box HTTP (96 kasus lulus) dan responsivitas (69 pemeriksaan lulus); lihat `05_Pengujian_Sistem`.
- Pengujian lintas peramban dan perangkat fisik belum dilakukan.
