# Laporan Pengujian Menyeluruh EVENTRA

Tanggal laporan: 1 Desember 2026  
Ruang lingkup: audit dan pengujian saja. Tidak ada kode aplikasi, desain, `.env`, atau database utama yang diubah dalam tahap ini.

## Ringkasan

| Area | Status | Temuan utama |
|---|---|---|
| Backend | PASS sebagian | 16 feature test sebelumnya lulus; audit statis menyeluruh semua endpoint belum lengkap. |
| Frontend | BELUM DIUJI sebagian | Build Vite sebelumnya lulus; inspeksi visual responsif lintas perangkat belum dijalankan. |
| Integrasi | PASS sebagian | Alur utama diuji pada SQLite in-memory; bukan terhadap database/layanan produksi. |
| Keamanan | FAIL | `composer audit` sebelumnya melaporkan 5 advisory Symfony pada dependency production. |
| Hosting | BELUM DIUJI | Belum ada verifikasi pada paket/konfigurasi hosting target. |

## Backend

| Pengujian | Status | Temuan dan lokasi | Prioritas | Rekomendasi |
|---|---|---|---|---|
| Feature test alur inti | PASS | `tests/Feature/CriticalFlowsTest.php`: 16 test, 69 assertion pada eksekusi terdahulu. | — | Jalankan kembali sesudah perubahan dependency dan sebelum rilis. |
| Isolasi database test | PASS | `phpunit.xml` memaksa `APP_ENV=testing`, SQLite `:memory:`, URL database kosong, serta cache/session/mail/queue test; test juga memeriksa koneksi SQLite. | — | Pertahankan guard ini. Jangan jalankan test dengan konfigurasi alternatif yang mengarah ke MySQL utama. |
| Halaman publik | PASS | Test home, events, facilities, about dalam `tests/Feature/CriticalFlowsTest.php`. | — | Tambah pemeriksaan halaman publik lain bila ada route tambahan. |
| Login, logout, dan role | PASS sebagian | Login admin/super-admin menggunakan username/email, login student, pembatasan role, logout dan redirect profil diuji pada feature test. | Sedang | Tambahkan matriks akses untuk seluruh route privat dan semua role. |
| Registrasi dan persetujuan kampus | PASS | Pendaftaran kampus menyimpan dokumen privat dan akun admin nonaktif; persetujuan super-admin mengaktifkan admin; registrasi student dibatasi kampus disetujui. | — | Uji alur email/verifikasi di lingkungan staging sebelum rilis. |
| Event dan registrasi student | PASS | Pembuatan/publikasi event, kuota, tiket milik student, dan duplikasi registrasi diuji. | — | Uji kondisi bersamaan (dua registrasi untuk satu slot terakhir) sebelum penggunaan ramai. |
| Fasilitas dan jadwal | PASS | Upload foto fasilitas, jadwal bentrok ditolak dan jadwal berdampingan diterima. | — | Verifikasi perilaku konkurensi dan timezone di staging. |
| Privasi dokumen kampus | PASS | Unduhan ditolak untuk admin biasa dan diterima untuk super-admin pada test. | — | Pertahankan storage privat dan authorization pada setiap jalur unduh. |
| Relasi dan query terhadap data nyata | BELUM DIUJI | Feature tests memakai database sementara; keadaan dan integritas database MySQL lokal/produksi tidak diperiksa atau diubah. | Sedang | Lakukan pemeriksaan read-only pada salinan/staging dengan persetujuan dan backup yang sesuai. |
| Seluruh route/controller dan 404/403/419/500 | BELUM DIUJI | Test mencakup alur terpilih, bukan seluruh route, input, route binding, CSRF browser, dan respons error. | Tinggi | Buat route-to-role matrix dan feature test negatif sebelum rilis. |

## Frontend

| Pengujian | Status | Temuan dan lokasi | Prioritas | Rekomendasi |
|---|---|---|---|---|
| Build aset Vite | PASS (eksekusi terdahulu) | Build Vite 7.3.8 selesai dengan 61 modul pada pemeriksaan terdahulu. | — | Jalankan build produksi lagi pada lingkungan yang memiliki toolchain lengkap. |
| JavaScript | PASS sebagian (eksekusi terdahulu) | Pemeriksaan sintaks file JS yang diperiksa sebelumnya lulus, termasuk `landing.js` dan `cinema-scene.js`. | — | Ulangi syntax check pada semua entry point dan modul aplikasi. |
| Aset lokal dan manifest | PASS sebagian (audit terdahulu) | Referensi `asset()` lokal yang diperiksa sebelumnya ditemukan; manifest build tersedia saat audit tersebut. | Sedang | Periksa ulang hasil akhir build dan request aset di browser staging. |
| Tampilan desktop/tablet/mobile | BELUM DIUJI | Tidak ada pengujian visual/browser otomatis lintas ukuran layar yang dijalankan untuk laporan ini. | Sedang | Jalankan smoke test pada tiga viewport dan browser yang ditargetkan. |
| Tombol, modal, navigasi, animasi 3D | BELUM DIUJI | Tidak diverifikasi dengan interaksi browser; pemeriksaan build/sintaks tidak membuktikan perilaku runtime. | Sedang | Uji interaksi halaman secara manual/otomatis tanpa mengganti desain atau animasi. |
| Aksesibilitas dan konsistensi visual | BELUM DIUJI | Tidak dilakukan audit visual atau screen reader. | Rendah | Tinjau kontras, fokus keyboard, label form, dan layout bersama pemilik UI/UX. |

## Integrasi

| Pengujian | Status | Temuan dan lokasi | Prioritas | Rekomendasi |
|---|---|---|---|---|
| Frontend ke backend untuk alur inti | PASS sebagian | Request halaman dan form alur utama berjalan pada feature tests dengan database SQLite sementara. | — | Lengkapi uji browser end-to-end untuk role dan navigasi. |
| Sumber data database | PASS sebagian | Test membuat dan membaca data melalui model/database test; tidak semua widget atau tabel UI diverifikasi. | Sedang | Cocokkan setiap daftar/detail dashboard dengan query dan data fixture non-produksi. |
| Upload poster/foto | PASS sebagian | Upload poster event dan foto fasilitas diuji dengan storage test/fake; ini tidak membuktikan storage hosting persisten. | Tinggi | Uji upload dan pembacaan ulang pada storage staging persisten. |
| Login/session dan alur lintas request | PASS sebagian | Login/logout dan pembatasan akses inti diuji; konfigurasi cookie HTTPS produksi belum diuji. | Sedang | Lakukan uji session melalui HTTPS pada staging. |
| Mail reset password | BELUM DIUJI | Pengiriman ke SMTP eksternal tidak dicoba; test menggunakan mail driver array. | Sedang | Konfigurasikan SMTP staging lalu uji reset password end-to-end. |
| Scheduler dan sinkronisasi status event | BELUM DIUJI | Tidak ada pengujian scheduler pada layanan hosting target. | Sedang | Pastikan cron/worker scheduler tersedia dan verifikasi perubahan status berdasarkan waktu pada staging. |

## Keamanan

| Pengujian | Status | Temuan dan lokasi | Prioritas | Rekomendasi |
|---|---|---|---|---|
| Audit dependency Composer | FAIL | Audit terdahulu menemukan 5 advisory production pada `symfony/http-kernel`, `symfony/mailer`, dan `symfony/routing`. Rujukan: [CVE-2026-133743](https://symfony.com/cve-2026-133743), [CVE-2026-133751](https://symfony.com/cve-2026-133751), [CVE-2026-133755](https://symfony.com/cve-2026-133755), [CVE-2026-133746](https://symfony.com/cve-2026-133746), [CVE-2026-133754](https://symfony.com/cve-2026-133754). | Tinggi | Perbarui dependency Symfony ke versi yang memperbaiki advisory melalui perubahan terpisah; setelah itu jalankan ulang test dan audit. Tidak ada dependency production yang diubah dalam tahap ini. |
| Otorisasi dokumen privat | PASS pada alur teruji | Feature test memastikan admin biasa ditolak dan super-admin dapat mengunduh dokumen kampus privat. | Tinggi | Tambah kasus unauthenticated, IDOR lintas kampus, dan berkas yang tidak ditemukan. |
| Validasi upload | PASS sebagian | Jalur upload poster/foto diuji; cakupan format tidak valid, MIME palsu, ukuran maksimum, nama/path berbahaya belum lengkap. | Tinggi | Tambahkan test negatif untuk format, ukuran, MIME, serta otorisasi dan lokasi penyimpanan. |
| CSRF/XSS/SQL injection | BELUM DIUJI menyeluruh | Tidak ada penetration test. Proteksi framework saja tidak membuktikan seluruh template/query aman. | Tinggi | Audit escaping Blade, query mentah, CSRF form, dan lakukan uji keamanan terarah pada staging. |
| Secret dan `.env` | PASS untuk batasan audit | Isi `.env` tidak dibuka atau dicantumkan. Pemeriksaan konfigurasi dilakukan tanpa menampilkan kredensial. | — | Pastikan `.env` dan secret tidak masuk repository atau log deployment. |

## Teknis dan Hosting

| Pengujian | Status | Temuan dan lokasi | Prioritas | Rekomendasi |
|---|---|---|---|---|
| Composer dependency dasar | PASS (pemeriksaan terdahulu) | `composer validate` lulus; toolchain terdahulu memakai Laravel 12.72.0 dan PHP 8.4.12. | — | Pastikan PHP extension dan versi hosting cocok dengan `composer.json`. |
| PHPUnit/Collision | PASS (pemeriksaan terdahulu) | PHPUnit 11.5.58 dan Collision 8.9.6 tersedia sebagai dependency development. | — | Jangan memasang dependency development pada production. |
| Build frontend | PASS (pemeriksaan terdahulu) | Vite build selesai pada pemeriksaan sebelumnya. | — | Pastikan build dilakukan sebelum rilis dan direktori `public/build` ikut tersedia. |
| Konfigurasi HTTPS/trusted proxy/session production | BELUM DIUJI | Nilai hosting belum tersedia dan tidak diverifikasi pada provider. | Tinggi | Terapkan hanya setelah provider diketahui; uji HTTPS, trusted proxy dan secure cookie di staging. |
| Storage persisten dan symlink | BELUM DIUJI | Test storage fake tidak memeriksa disk provider, retensi, backup, kapasitas, atau symlink produksi. | Tinggi | Uji upload, baca, unduh privat, backup, dan pemulihan pada storage persisten staging. |
| Performa, RAM, dan beban | BELUM DIUJI | Tidak dilakukan load test atau pengukuran memori server. | Sedang | Ukur beban representatif pada staging dan tetapkan kapasitas berdasarkan hasil. |
| Hosting target dan cold start | BELUM DIUJI | Tidak ada resource hosting dibuat atau konfigurasi provider yang diuji. | Sedang | Verifikasi limit runtime, storage, MySQL, proses scheduler, dan sleep/cold start langsung dari provider sebelum memilih paket. |

## Catatan pelaksanaan tahap ini

Eksekusi terminal pada sesi audit ini gagal dimulai karena helper terminal melaporkan `setup refresh had errors`. Karena itu tidak ada klaim bahwa seluruh perintah pemeriksaan dijalankan ulang pada 1 Desember 2026. Hasil PASS yang bertanda “pemeriksaan terdahulu” berasal dari catatan pengujian workspace sebelumnya; pemeriksaan tersebut mencatat 16 test/69 assertion dan build sukses. Tidak ada perubahan kode atau database dilakukan pada tahap ini.

## Langkah berikutnya

1. Jalankan ulang `php artisan test` setelah memastikan `phpunit.xml` tetap memaksa SQLite `:memory:` dan tidak memiliki URL database.
2. Jalankan ulang `composer audit`; tangani advisory Symfony dalam perubahan terpisah sebelum deployment.
3. Lengkapi pengujian route-role, validasi negatif, status error, serta akses silang dokumen.
4. Jalankan browser smoke test desktop/tablet/mobile dan uji storage, SMTP, scheduler, HTTPS pada staging.
5. Tinjau hasil dan minta persetujuan sebelum melakukan perbaikan kode.

