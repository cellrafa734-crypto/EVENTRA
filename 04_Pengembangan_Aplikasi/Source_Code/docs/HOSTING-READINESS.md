# Audit Kesiapan Hosting EVENTRA

**Tanggal audit:** 30 November 2026  
**Status:** audit baca-saja; belum ada deployment atau perubahan konfigurasi hosting.

## Ringkasan

EVENTRA adalah aplikasi Laravel 12 dengan batas PHP `^8.4.1`, MySQL, login berbasis session, penyimpanan poster/foto kampus di disk `public`, dan dokumen pendaftaran kampus di disk `local`. Migrasi lokal yang tercatat sudah berjalan: lima file migrasi aplikasi mencakup kampus, pengguna, event, registrasi, fasilitas/jadwal, notifikasi, session, cache, dan queue. Ukuran alokasi tabel yang terlihat untuk skema EVENTRA lokal berjumlah kira-kira 640 KB pada jumlah data saat audit; ini bukan proyeksi pertumbuhan.

**EthioDeploy Free paling cocok untuk demonstrasi kelas singkat dengan URL publik**, karena menawarkan PHP/Laravel, MySQL 8.4, HTTPS, dan subdomain gratis. Namun, deployment siap penuh membutuhkan penyesuaian koneksi `DATABASE_URL`/`DB_URL` dan storage persisten untuk unggahan. File sistem aplikasi di EthioDeploy terhapus saat deploy, serta layanan tidur setelah 30 menit tanpa trafik. RAM aplikasi 256 MB juga terbatas. Paket gratis cukup untuk demo ringan setelah perbaikan, tetapi belum menjamin akses selalu cepat atau unggahan tahan redeploy.

## 1. Kebutuhan server

| Komponen | Kebutuhan EVENTRA | Catatan hosting |
|---|---|---|
| PHP | `^8.4.1`; lokal PHP 8.4.12 | Sediakan PHP 8.4.x untuk web dan CLI/Artisan. |
| Laravel | `laravel/framework ^12.0`; terpasang 12.72.0 | Document root harus menunjuk ke `public/`, bukan root proyek. |
| Ekstensi PHP | Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer, XML; MySQL memerlukan `pdo_mysql` | Pastikan ekstensi tersedia di PHP-FPM dan CLI. Aplikasi memvalidasi gambar/PDF. |
| Web server | Nginx + PHP-FPM atau Apache dengan rewrite Laravel | Semua request aplikasi diarahkan ke `public/index.php`; `storage` dan `bootstrap/cache` dapat ditulis PHP. |
| Build aset | Node.js/npm saat build melalui `npm run build` | Runtime Node tidak diperlukan untuk request normal. |
| Database | MySQL/InnoDB, foreign key, `utf8mb4`; config juga menyediakan MariaDB | Hindari SQLite di filesystem container sementara. |

Laravel 12 mendukung PHP minimal 8.2, tetapi batas Composer EVENTRA lebih tinggi, yaitu PHP 8.4.1. Batas proyek yang menentukan kompatibilitas. Lihat [panduan deployment Laravel 12](https://laravel.com/docs/12.x/deployment).

## 2. Database, migrasi, relasi, dan seeder

- `migrate:status` (baca-saja) menunjukkan lima migrasi aplikasi berstatus **Ran**. Tabel utama meliputi `campuses`, `users`, `event_categories`, `events`, `event_registrations`, `facilities`, `facility_schedules`, `notifications`, `sessions`, cache, dan queue.
- Relasi dilindungi foreign key. Unique index mencegah duplikasi email/username, slug event, kode tiket, dan pasangan event/peserta. Kebijakan cascade/restrict/null sudah ditentukan.
- `event_categories.campus_id` nullable untuk kategori global. Skema memakai enum status/role sehingga database MySQL/MariaDB perlu mendukung enum dan foreign key.
- Snapshot lokal mencakup 29 pengguna, 4 kampus, 18 event, 98 registrasi, 12 fasilitas, dan 20 jadwal. Alokasi ukuran tabel EVENTRA kira-kira 640 KB. `db:show` menampilkan 5.80 MB untuk seluruh server MySQL lokal yang memiliki beberapa skema, jadi angka itu bukan ukuran EVENTRA. Command `tinker` tidak terpasang sehingga ukuran skema yang presisi tidak diperoleh.
- Seeder kategori, Super Admin, dan data demo tersedia. `DemoDataSeeder` membuat akun/kampus/event dan file demo; jangan seed data demo ke database produksi berisi data nyata. Perintah `eventra:install --fresh` menjalankan `migrate:fresh`; jangan gunakan opsi itu pada data yang harus dipertahankan.
- Siapkan backup dan uji pemulihan sebelum migrasi produksi. Belum ada migrasi produksi atau transfer data.

## 3. Upload dan penyimpanan file

| File | Lokasi sekarang | Batas/akses | Dampak hosting |
|---|---|---|---|
| Poster event | `storage/app/public/posters` (`public` disk) | JPG/PNG/WEBP, maksimal 2 MB; disajikan dari `/storage/...` | Perlu volume persisten atau object storage. |
| Foto fasilitas | `storage/app/public/facilities` | JPG/PNG/WEBP, maksimal 2 MB | Perlu storage persisten. |
| Dokumen kampus | `storage/app/private/campus-documents` (`local` disk) | PDF/JPG/JPEG/PNG, maksimal 2 MB; controller membatasi akses Super Admin | Harus tetap privat dan persisten; jangan sajikan langsung dari direktori publik. |
| Aset demo | `database/seed_assets/` lalu disalin oleh seeder | SVG, bukan upload pengguna | Ikut source/build; seed hanya untuk demo. |
| Aset statis/video | `public/assets/` | Sekitar 3.0 MB total; video lokal sekitar 0.95 MB | Dapat disajikan web server/CDN. |

Symlink `public/storage -> storage/app/public` didefinisikan di `config/filesystems.php`; jalankan `storage:link` pada deployment pertama atau gunakan startup host. Symlink tidak membuat file persisten jika filesystem container dibuang. Disk S3 sudah dikonfigurasi, tetapi controller upload masih menggunakan disk lokal. Dibutuhkan object storage kompatibel S3 dan perubahan konfigurasi sebelum file pengguna tahan redeploy. Bucket dokumen harus privat; poster/foto dapat menggunakan akses publik terkontrol.

## 4. Queue, scheduler, cache, session, dan email

- Tidak ditemukan job aplikasi yang memakai `ShouldQueue`; aksi saat ini berjalan dalam request. Queue database tersedia, tetapi worker tidak tampak sebagai kebutuhan fitur yang sudah ada. Jika ada job di masa depan, sediakan worker `queue:work` dan pantau failed jobs.
- `routes/console.php` menjadwalkan `eventra:sync-status` tiap menit. Host perlu cron `* * * * * php artisan schedule:run` atau scheduler terkelola. Middleware web juga menyinkronkan status event saat ada trafik, sehingga pada host yang tidur pembaruan bisa tertunda sampai ada request.
- Session dan cache default menggunakan MySQL (`SESSION_DRIVER=database`, `CACHE_STORE=database`); tabel terkait sudah dimigrasikan. Cookie session mengaktifkan `http_only` dan `same_site=lax`; `secure` bergantung environment dan perlu aktif di HTTPS production.
- Mail default adalah `log`; reset password tidak mengirim email sungguhan pada konfigurasi ini. Atur SMTP/provider dan alamat pengirim di secret/environment hosting, lalu uji link reset.

## 5. Aset dan akses jaringan

- CSS, JS, Chart.js, Three.js, Bootstrap Icons, dan font Inter/Plus Jakarta Sans tersedia lokal. Build memakai `npm run build`; pastikan `public/build` dibuat saat deploy.
- Layout mengambil Google Fonts dari `fonts.googleapis.com`/`fonts.gstatic.com`; gambar fallback memakai Unsplash/Pexels. Bila jaringan kampus memblokir domain eksternal, font/gambar fallback dapat gagal, sementara aset lokal tetap tersedia.
- Beranda memuat video lokal ~0.95 MB; bandwidth bertambah saat beberapa dosen/pengguna membuka video bersamaan.

## 6. URL, HTTPS, proxy, dan production

- `artisan about` menunjukkan setup lokal: environment `local`, debug aktif, URL localhost, Laravel 12.72.0, PHP 8.4.12, timezone Asia/Jakarta. Nilai secret tidak dibaca atau dicantumkan. Ini belum konfigurasi production.
- Production perlu `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<url-hosting>`, serta `APP_KEY` yang tetap dari secret manager hosting. `.env` lokal tidak diubah dan tidak boleh disalin ke repo.
- `bootstrap/app.php` belum mengatur trusted proxies. Di belakang reverse proxy, sesuaikan `trustProxies` dengan dokumentasi host supaya URL asset, redirect HTTPS, dan secure cookie tepat. Jangan mempercayai proxy sembarang pada host yang tidak tepercaya.
- `config/database.php` membaca `DB_URL`; EthioDeploy memberikan `DATABASE_URL`. Perlu fallback kode `DB_URL` ke `DATABASE_URL`, atau set `DB_URL` dengan cara yang didukung provider.
- Jalankan cache config/route/view setelah environment host tersedia, cek izin tulis `storage` dan `bootstrap/cache`, serta health route `/up`.

## 7. RAM dan performa

- Aplikasi menjalankan Laravel/PHP-FPM, query relasional, session/cache database, dan halaman beranda dengan aset/video. Penggunaan nyata perlu diukur dengan load test; belum ada hasil uji beban di hosting.
- RAM 256 MB EthioDeploy Free berpotensi cukup untuk demo ringan dengan sedikit pengguna, tetapi proses startup/build dan beberapa worker web dapat mendekati batas. Pantau restart, OOM, waktu boot, dan log.
- Database awal jauh di bawah kuota 512 MB, tetapi kapasitas upload perlu storage terpisah. Uji cold start, waktu respons, dan trafik video dari jaringan kampus.

## 8. Kecocokan EthioDeploy Free

| Batas resmi | Penilaian |
|---|---|
| PHP/FPM + Nginx, PHP 8.2–8.5 (prefer 8.4) | **Cocok** dengan batas `^8.4.1`. |
| Composer/npm build otomatis, `storage:link`, cache config/route/view | **Cocok**, setelah URL database/proxy diuji. |
| MySQL 8.4, 512 MB database dan 512 MB memori database | **Cocok untuk dataset demo saat ini**. |
| Aplikasi 256 MB RAM / 0.5 CPU | **Terbatas**; hanya rekomendasi demo ringan, belum lolos load test. |
| Tidur setelah 30 menit idle; app/database berhenti lalu bangun saat request | **Demo bisa**, tetapi pengunjung pertama dapat menunggu cold start; bukan layanan selalu siap. |
| Filesystem app dibersihkan saat deploy; Free tanpa custom domain | **Tidak cocok untuk upload lokal persisten**; perlu object storage eksternal dan URL memakai subdomain provider. |
| Worker queue dan scheduler berhenti ketika aplikasi tidur | Scheduler berisiko tertunda; middleware menyediakan pembaruan status saat ada trafik. |

Menurut [panduan Laravel EthioDeploy](https://ethiodeploy.com/deploy/laravel) dan [spesifikasi Free MySQL](https://ethiodeploy.com/free-mysql-hosting) yang diperiksa pada tanggal laporan, EthioDeploy Free cukup untuk demo singkat setelah konfigurasi DB/proxy dan storage diperbaiki. Paket ini belum menjamin akses selalu tersedia atau unggahan bertahan saat redeploy. Kebijakan provider dapat berubah.

## 9. Perbandingan alternatif

| Hosting | PHP + MySQL | Batas gratis penting | Kesesuaian |
|---|---|---|---|
| **EthioDeploy Free** | Laravel/PHP dan MySQL 8.4 | DB 512 MB; app 256 MB RAM; idle sleep 30 menit; filesystem ephemeral; subdomain provider | **Demo paling langsung** setelah adaptasi DB/proxy dan object storage. |
| **Railway Free** | MySQL tersedia | $1 kredit bulanan; hingga 0.5 GB RAM dan 0.5 GB volume per service; usage-based | Fleksibel dan ada volume, tetapi kredit dapat habis. Cek biaya aktual dan scheduler. [Harga resmi](https://railway.com/pricing). |
| **Render Free** | Web service tersedia; database gratis utamanya PostgreSQL, MySQL perlu provider lain | Sleep 15 menit; filesystem default ephemeral; persistent disk atau storage eksternal diperlukan | Lebih banyak komponen untuk kebutuhan MySQL. [FAQ resmi](https://render.com/docs/faq). |
| **alwaysdata Free** | PHP dan database tersedia; PHP 8.4 tercantum | 1 GB disk dan 256 MB RAM; penggunaan free non-profit; website dibatasi alamat `alwaysdata.net` | Shared hosting sederhana, tetapi batas paket kurang cocok untuk layanan kampus yang perlu ketersediaan/pemakaian luas. [Harga/batas](https://help.alwaysdata.com/en/docs/admin-billing/billing/public-cloud-prices/) dan [versi PHP](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/). |

Untuk URL presentasi, EthioDeploy Free paling praktis. Untuk akses stabil kapan saja, pilih paket always-on dengan database serta storage persisten, bukan tier gratis yang tidur.

## 10. Risiko dan perbaikan sebelum deployment

1. Tetapkan production environment melalui secret manager hosting: URL HTTPS final, debug mati, APP key tetap, koneksi MySQL, session/cache, dan mail. Jangan gunakan `.env` lokal.
2. Putuskan penyimpanan upload. Untuk EthioDeploy gunakan object storage S3-kompatibel; uji upload, baca, ganti, hapus, dan ketahanan setelah redeploy. Dokumen kampus wajib privat.
3. Sesuaikan pemetaan `DATABASE_URL`/`DB_URL`; uji koneksi dan `migrate:status` pada database hosting baru sebelum migrasi.
4. Atur trusted proxy serta secure cookie; uji redirect HTTPS, login, logout, session, dan URL aset.
5. Konfigurasi SMTP sungguhan dan uji lupa/reset password.
6. Pilih scheduler sesuai tidur host. Jangan mengandalkan worker/scheduler background yang berhenti saat idle.
7. Verifikasi PHP CLI/FPM dan ekstensi, `npm run build`, route cache, health endpoint, izin tulis, serta alur login/pendaftaran/upload di staging.
8. Siapkan backup dan pemulihan database serta file. Jangan menjalankan seeder demo, `--fresh`, atau `migrate:fresh` terhadap data penting.
9. Uji URL hosting dari jaringan kampus, termasuk cold start, aset eksternal, video, reset password, status event, dan beberapa pengguna bersamaan. Ukur waktu respons dan RAM pada host nyata.

### Referensi teknis

- [Deployment Laravel 12](https://laravel.com/docs/12.x/deployment)
- [Scheduler Laravel 12](https://laravel.com/docs/12.x/scheduling)
- [EthioDeploy Laravel](https://ethiodeploy.com/deploy/laravel)
- [EthioDeploy Free MySQL](https://ethiodeploy.com/free-mysql-hosting)
- [Railway pricing](https://railway.com/pricing)
- [Render FAQ](https://render.com/docs/faq)
- [alwaysdata package limits](https://help.alwaysdata.com/en/docs/admin-billing/billing/public-cloud-prices/)
- [alwaysdata PHP configuration](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/)
