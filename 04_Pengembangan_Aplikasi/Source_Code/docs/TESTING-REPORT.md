# Laporan Pengujian Otomatis EVENTRA

**Tanggal:** 30 November 2026  
**Ruang lingkup:** menyiapkan dan menjalankan feature test lokal. Tidak ada deployment, perubahan `.env`, migrasi/seed ke MySQL lokal, atau perubahan data akun lokal.

## Temuan dan perubahan dependency

- Sebelum perubahan, `composer.json` sudah mendeklarasikan PHPUnit `^11.5` dan Collision `^8.8` sebagai `require-dev`, tetapi `composer.lock` belum memuat keduanya dan binary belum ada di `vendor`. Akibatnya Artisan tidak mengenali command `test`.
- Setelah runner terpasang, test harness Laravel gagal dengan `Class "Mockery" not found`. Mockery belum terdaftar sebagai dependency development.
- Ditambahkan `mockery/mockery:^1.6` ke `require-dev`. Lockfile sekarang memuat Mockery 1.6.15, PHPUnit 11.5.58, Collision 8.9.6, dan Hamcrest 3.0.0 sebagai dependency test.
- Perbandingan lock sebelum/sesudah menunjukkan **0 perubahan versi paket production**. Symfony versi yang sebelumnya terkunci dipertahankan. Composer validate menyatakan `composer.json` dan `composer.lock` valid.
- `composer check-platform-reqs` lulus untuk seluruh paket yang terpasang pada PHP 8.4.12. Ekstensi `pdo_sqlite` dan `sqlite3` tersedia.

## Isolasi database pengujian

`phpunit.xml` memaksa environment test (override aktif) ke:

- `APP_ENV=testing`
- `DB_CONNECTION=sqlite`
- `DB_DATABASE=:memory:`
- `DB_URL` dan `DATABASE_URL` kosong
- cache/session/queue/mail menggunakan driver ringan untuk test

Ini mencegah URL MySQL lokal atau URL database yang diwariskan dari environment memilih koneksi pengujian. Sebuah safety test juga memeriksa driver SQLite, database `:memory:`, dan URL koneksi kosong. Test tersebut lulus. `RefreshDatabase` hanya membangun migrasi pada database SQLite sementara selama proses test.

## Test yang dijalankan

Perintah final: `php artisan test`

**Hasil: 16 lulus, 0 gagal, 69 assertion; durasi 3,33 detik.**

| Cakupan | Hasil |
|---|---|
| Safety check database test SQLite in-memory | Lulus |
| Beranda dan halaman publik event, fasilitas, tentang | Lulus |
| Login Super Admin/Admin Kampus dan Mahasiswa | Lulus |
| Mahasiswa ditolak dari rute Admin Kampus dan Super Admin | Lulus |
| Logout dan session tidak lagi dapat membuka profil | Lulus |
| Pendaftaran kampus, admin nonaktif saat menunggu, dokumen tersimpan privat | Lulus |
| Pendaftaran mahasiswa hanya pada kampus disetujui | Lulus |
| Persetujuan kampus mengaktifkan Admin Kampus | Lulus |
| Dokumen kampus hanya dapat diakses Super Admin | Lulus |
| Buat dan publikasikan event | Lulus |
| Upload poster event dan foto fasilitas ke disk `public` | Lulus |
| Benturan jadwal fasilitas ditolak; slot bersebelahan diterima | Lulus |
| Registrasi event, kuota, tiket pemilik, dan pendaftaran ganda | Lulus |
| Export CSV peserta dengan BOM UTF-8 | Lulus |
| Seeder Super Admin tidak mengganti password akun yang sudah ada | Lulus di SQLite test |

Selama setup, eksekusi awal gagal sebelum assertion karena Mockery tidak tersedia; dependency tersebut ditambahkan dan suite dijalankan ulang hingga lulus. Opsi `--no-interaction` tidak diteruskan lagi karena Artisan meneruskannya ke PHPUnit, yang tidak mengenal opsi itu.

## Kegagalan dan advisories dependency

- `composer audit` menemukan **5 security advisories pada 3 paket production** di lock yang diuji: `symfony/http-kernel` (CVE-2026-133743), `symfony/mailer` (CVE-2026-133751 dan CVE-2026-133755), serta `symfony/routing` (CVE-2026-133746 dan CVE-2026-133754). Audit ditandai gagal (exit code 1). Rincian: [Symfony 133743](https://symfony.com/cve-2026-133743), [Symfony 133751](https://symfony.com/cve-2026-133751), [Symfony 133755](https://symfony.com/cve-2026-133755), [Symfony 133746](https://symfony.com/cve-2026-133746), [Symfony 133754](https://symfony.com/cve-2026-133754).
- Versi production tidak diubah pada tahap testing. Advisories ini perlu ditangani sebagai pekerjaan keamanan terpisah sebelum hosting publik; pembaruan Symfony dapat memengaruhi production dan memerlukan regression test ulang.
- Composer CLI tidak memuat ekstensi ZIP secara default, walaupun DLL tersedia. Dependency arsip dipasang dengan ekstensi ZIP yang diaktifkan sementara untuk proses Composer saja. Tidak ada perubahan `php.ini` sistem atau file konfigurasi permanen.

## Yang belum tercakup

- Reset password sampai email terkirim melalui SMTP nyata; butuh kredensial dan domain pengirim staging.
- Verifikasi akses lintas kampus untuk setiap operasi edit/hapus seluruh resource, validasi file invalid/batas ukuran, serta semua cabang pembatalan event dan jadwal.
- Uji object storage persisten, policy bucket privat, dan pemulihan file setelah redeploy; belum tersedia bucket hosting.
- Scheduler dan cold start provider, TLS/trusted proxy, penggunaan RAM, serta akses eksternal Google Fonts/Unsplash/Pexels tidak dapat diuji tanpa staging.
- Browser visual untuk landing page, WebGL/animasi 3D, reduced-motion, dan Lighthouse belum dijalankan. Build/aset sudah diperiksa dalam laporan pra-deployment, tetapi itu bukan pengganti uji browser nyata.
- Tidak ada file test unit di `tests/Unit`; suite sekarang berisi feature test di `tests/Feature/CriticalFlowsTest.php`.

## Batas keamanan yang dipatuhi

- Tidak mengubah atau membaca isi `.env` secara langsung.
- Tidak menjalankan migration/seed/reset pada MySQL lokal EVENTRA.
- Test seeder berjalan hanya di SQLite in-memory.
- Tidak mengubah akun aktif, desain, fitur, atau melakukan deployment.

## Langkah berikutnya

1. Tangani advisories Symfony sebagai patch keamanan terpisah, lalu jalankan ulang seluruh 16 test dan `composer audit`.
2. Tambahkan test untuk akses lintas kampus dan validasi unggahan sebelum staging.
3. Setelah layanan dipilih, lakukan pengujian SMTP, object storage privat/publik, scheduler, proxy HTTPS, dan browser di staging.
