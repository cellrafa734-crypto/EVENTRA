# Laporan Persiapan Pra-Deployment EVENTRA

**Tanggal:** 30 November 2026  
**Lingkup:** persiapan lokal saja. Belum deploy, membuat resource hosting, mengubah `.env`, atau mengubah isi database.

## Perubahan yang dilakukan

1. `config/database.php`: setiap driver database kini membaca `DB_URL` lebih dulu lalu fallback ke `DATABASE_URL`. Pengaturan host lokal tidak berubah selama `DB_URL` tidak disetel; jika `DB_URL` ada, ia tetap menang.
2. `config/app.php` dan `app/Providers/AppServiceProvider.php`: menambahkan `TRUSTED_PROXIES` yang opsional. Trust proxy baru diaktifkan jika environment menyediakan alamat/range. Nilainya dibaca setelah Laravel memuat konfigurasi. Tidak ada wildcard atau alamat proxy hosting yang diasumsikan.
3. `config/session.php`: cookie session otomatis `secure` jika `APP_ENV=production`; pengaturan eksplisit `SESSION_SECURE_COOKIE` tetap dapat mengesampingkan. `http_only=true` dan `same_site=lax` tetap seperti sebelumnya.
4. `.env.example`: menambahkan komentar petunjuk production untuk `SESSION_SECURE_COOKIE` dan `TRUSTED_PROXIES`. `.env` lokal tidak disentuh.
5. Handler upload tidak diubah. Saat ini poster/foto masih memakai disk `public` lokal dan dokumen kampus memakai disk `local` privat. Perubahan langsung ke object storage ditunda karena bucket, kredensial, URL, dan aturan privasi hosting belum disediakan; memindahkan data sekarang berisiko memutus file yang tercatat di database.

## Storage yang harus disiapkan pada tahap hosting

- **Poster event dan foto fasilitas:** pilih bucket object storage S3-kompatibel atau volume persisten. Public disk harus menghasilkan URL yang dapat dibaca dan objek harus disetel public-read sesuai layanan/bucket policy. Jangan menganggap `storage:link` cukup pada filesystem ephemeral.
- **Dokumen kampus:** simpan di disk/bucket privat yang terpisah atau prefix privat. Controller download harus tetap melewati autentikasi Super Admin. Jangan membuat URL publik permanen untuk dokumen identitas. Pilihan implementasi yang disarankan adalah disk privat S3-compatible dan download melalui controller/URL sementara bertanda tangan setelah provider mendukungnya.
- **Migrasi file lama:** sebelum mengubah disk upload, backup file dan database bersama-sama, lalu salin file lama ke storage baru dengan mempertahankan path yang tersimpan pada kolom poster/photo/identity_document. Verifikasi jumlah, checksum, akses, dan pemulihan. Jangan jalankan penyalinan terhadap database produksi sebelum bucket dan izin akses disepakati.
- Nilai endpoint, region, bucket, policy, batas ukuran, dan kredensial **belum diketahui**. Jangan mengisi konfigurasi provider hingga dipilih dan diverifikasi.

## Database URL dan runtime

- Fallback `DB_URL ?: DATABASE_URL` menjaga konfigurasi lama dan mendukung platform yang hanya menyediakan `DATABASE_URL`. EthioDeploy menyatakan variabel tersebut tersedia untuk add-on MySQL; kebutuhan fallback disebut di [panduan Laravel provider](https://ethiodeploy.com/deploy/laravel).
- Database lokal memakai MySQL 8.4.3 dan lima migrasi aplikasi terdeteksi sudah `Ran` pada audit sebelumnya. Tidak ada migration command dijalankan pada tahap ini.
- Saat hosting dipilih, uji koneksi tanpa menampilkan URL di log, jalankan `migrate:status`, lalu tinjau SQL migrasi yang pending. Backup dan target database baru/yang telah disetujui wajib tersedia sebelum `migrate --force`.

## Proxy, HTTPS, dan session

- Laravel hanya akan mempercayai alamat yang diberikan lewat `TRUSTED_PROXIES`. Masukkan alamat/range persis dari dokumentasi provider setelah hosting dipilih. Kosong berarti tidak ada tambahan proxy yang dipercaya.
- Untuk domain HTTPS, set `APP_URL` ke URL final, `APP_ENV=production`, `APP_DEBUG=false`, dan `SESSION_SECURE_COOKIE=true` pada konfigurasi rahasia hosting. Pastikan SSL provider aktif dan uji cookie dari browser.
- Perubahan lokal menjaga session non-production tetap mengikuti nilai sebelumnya. Middleware proxy ditambahkan melalui service provider agar konfigurasi tersedia setelah Laravel bootstrap; bootstrap CLI telah diuji kembali.

## Email reset password

Reset password EVENTRA membuat token 60 menit dan mengirim email secara sinkron melalui Laravel Mail. Default mailer `log` hanya mencatat isi/link ke log dan tidak mengirim email.

Hosting masih memerlukan SMTP atau layanan email transaksional yang dipilih: hostname, port, transport/TLS, username, password/API credential, alamat From yang tervalidasi, dan aturan SPF/DKIM/DMARC bila domain sendiri digunakan. Simpan kredensial hanya di secret/environment hosting. Uji pesan terkirim, tautan memakai HTTPS dan domain benar, masa berlaku token, dan email tidak masuk spam. Jangan menyimpan link reset di log production.

## Scheduler dan sinkronisasi status

- `routes/console.php` menjadwalkan `eventra:sync-status` setiap menit. Pada host always-on, sediakan cron/scheduler setiap menit untuk `php artisan schedule:run`.
- Middleware `SyncEventStatus` juga menggunakan cache key 60 detik dan memanggil sinkronisasi pada request web. Cache database mencegah tiap request melakukan sinkronisasi sendiri selama key berlaku. Ini memberi fallback pembaruan pada trafik, tetapi bukan jaminan ketepatan waktu saat aplikasi tidur.
- EthioDeploy Free menyebut worker dan scheduler berhenti ketika aplikasi tidur. Untuk demo, status bisa tertunda selama idle dan disegarkan ketika ada trafik berikutnya; untuk jadwal tepat waktu, perlu host always-on atau scheduler eksternal yang dapat mengakses app/database. Jangan menjalankan scheduler background sebelum perilaku sleep provider dikonfirmasi.
- Tidak ditemukan job app yang memakai `ShouldQueue`; belum ada kebutuhan worker queue terpisah untuk alur saat ini. Reset password berlangsung dalam request sehingga SMTP harus responsif.

## Build dan audit aset lokal

- `npm run build`: **lulus**, Vite 7.3.8 membangun 61 modul dan membuat `public/build/manifest.json` serta CSS/JS produksi.
- `node --check public/assets/js/landing.js` dan `cinema-scene.js`: **lulus** (tanpa error sintaks).
- Pemeriksaan referensi `asset()` dalam Blade terhadap `public/`: **lulus**, semua path lokal dengan prefix `assets/` atau `build/` ditemukan.
- Landing tetap menggunakan dynamic import lokal `cinema-scene.js`, yang mengekspor `createCampusScene` dan `createScene`; Three.js disimpan lokal di vendor assets. Fitur static fallback untuk WebGL/reduced-motion tetap ada. Tidak ada perubahan desain landing dan animasi 3D tidak diganti video.
- Poster default, foto fasilitas default, logo, ikon, font lokal, dan video berada di `public/assets`. Sebagian font/gambar fallback masih dari Google Fonts/Unsplash/Pexels sehingga memerlukan jaringan pengguna ke domain tersebut.
- Build browser nyata, tes visual WebGL, dan Lighthouse belum dijalankan. Pemeriksaan path tidak membuktikan permintaan eksternal berhasil dari jaringan kampus.

## Hasil pemeriksaan teknis

- PHP lint pada `config/database.php`, `config/app.php`, `config/session.php`, `bootstrap/app.php`, dan `app/Providers/AppServiceProvider.php`: **lulus**.
- `php artisan route:list --except-vendor`: **lulus**, Laravel dapat bootstrap dan menampilkan 90 route.
- Assertion konfigurasi terisolasi memakai URL sintetis: **lulus** untuk fallback `DATABASE_URL`, prioritas `DB_URL`, cookie secure default production, dan cookie non-secure default local. Nilai uji hanya dipakai pada proses sementara dan tidak menyentuh `.env`/database.
- `php artisan test`: **tidak dapat dijalankan** karena command test Laravel tidak terdaftar (dependensi PHPUnit/Collision tidak tersedia pada vendor saat audit). Tidak ada dependensi yang diunduh atau diubah dalam tahap ini.
- `npm run build` dan pemeriksaan aset: **lulus** seperti di atas.
- Belum ada pengujian integrasi terhadap object storage, SMTP, TLS/proxy di provider, browser dosen, atau scheduler host karena belum ada resource hosting.
- Database tidak dimigrasikan/di-seed dan tidak ada perintah reset/wipe yang dijalankan. Nilai `.env` lokal tidak ditampilkan atau diedit pada tahap persiapan.

## Checklist pengujian staging sebelum URL diberikan ke dosen

### Akses, login, dan keamanan

- [ ] Beranda HTTPS, redirect/asset URL tetap HTTPS di balik proxy.
- [ ] Login Super Admin dengan kredensial yang benar; akun tidak melihat rute Admin Kampus/Mahasiswa.
- [ ] Login Admin Kampus aktif; hanya dapat mengelola data kampusnya sendiri.
- [ ] Login Mahasiswa; role boundary menolak dashboard/rute Admin dan Super Admin.
- [ ] Logout membatalkan session; cookie memiliki `Secure`, `HttpOnly`, `SameSite=Lax`.
- [ ] Akun tidak aktif dan kampus belum disetujui tidak dapat masuk ke area yang dibatasi.

### Pendaftaran kampus dan dokumen

- [ ] Pendaftaran kampus valid dan invalid, termasuk tipe/ukuran file batas 2 MB.
- [ ] Dokumen disimpan privat dan hanya Super Admin terotorisasi dapat membukanya.
- [ ] Pengguna publik, mahasiswa, dan Admin Kampus mendapat penolakan saat meminta dokumen kampus lain.
- [ ] Dokumen tetap bisa dibuka setelah redeploy dan backup file dapat dipulihkan.

### Event, registrasi, dan fasilitas

- [ ] Admin membuat, mengedit, mempublikasikan, membatalkan event; status terlihat benar untuk role yang sesuai.
- [ ] Poster upload, ganti, hapus, URL poster publik, dan poster default bekerja setelah redeploy.
- [ ] Mahasiswa kampus yang sesuai mendaftar event; kuota, pendaftaran ganda, tiket, persetujuan, batal, dan kehadiran benar.
- [ ] Admin membuat/mengubah fasilitas dan jadwal; foto upload/ganti/hapus persisten.
- [ ] Konflik jadwal ditolak, jadwal berdampingan diterima, dan akses silang kampus ditolak.
- [ ] Scheduler mengubah status event/jadwal sesuai waktu; uji juga jeda ketika free app tidur dan bangun.

### Email, aset, dan pemulihan

- [ ] Reset password mengirim email nyata, tautan HTTPS/domain benar, token sekali pakai dan kedaluwarsa.
- [ ] Animasi 3D berjalan pada browser WebGL yang didukung; fallback tetap tampil jika WebGL tidak tersedia atau reduced motion aktif.
- [ ] CSS, JS, icon, gambar, poster, video, dan font lokal dapat dimuat; uji halaman di jaringan kampus yang membatasi domain eksternal.
- [ ] Uji build production, health route `/up`, log error, waktu cold start, penggunaan RAM, dan beberapa pengguna bersamaan.
- [ ] Backup lalu pulihkan database dan seluruh jenis file dari salinan uji sebelum memakai data penting.

## Langkah selanjutnya

1. Pilih provider dan pastikan secara tertulis URL, PHP/ekstensi, MySQL, proxy IP, sleep policy, scheduler, batas upload, dan penyimpanan persisten.
2. Pilih object storage untuk poster/foto serta dokumen privat; sepakati policy/retensi sebelum mengubah alur upload.
3. Siapkan SMTP terverifikasi dan seluruh environment production di panel secret provider.
4. Tambahkan/aktifkan dependensi tes yang diperlukan pada tahap terpisah, kemudian jalankan feature suite terhadap database SQLite sementara atau database staging terisolasi.
5. Setelah checklist staging lulus dan backup tersedia, minta persetujuan sebelum menjalankan migrasi/deployment atau memindahkan file/data.
