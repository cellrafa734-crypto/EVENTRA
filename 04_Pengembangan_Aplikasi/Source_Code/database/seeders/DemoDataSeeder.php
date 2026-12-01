<?php

namespace Database\Seeders;

use App\Models\Campus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\Facility;
use App\Models\FacilitySchedule;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Demo fixtures for a new, empty local database only. Never seed production. */
class DemoDataSeeder extends Seeder
{
    private array $names = ['Aditya Pratama', 'Bunga Lestari', 'Cahyo Nugroho', 'Dewi Anggraini', 'Eko Prasetyo', 'Fitri Handayani', 'Gilang Ramadhan', 'Hana Safitri', 'Indra Wijaya', 'Jasmine Putri', 'Kevin Saputra', 'Lestari Dewi', 'Muhammad Rizky', 'Nadia Azzahra', 'Oka Mahendra', 'Putri Maharani', 'Qori Amelia', 'Rafi Firmansyah', 'Salsabila Nur', 'Tegar Wicaksono'];
    private array $prodi = ['Teknik Informatika', 'Sistem Informasi', 'Manajemen', 'Akuntansi', 'Desain Komunikasi Visual', 'Teknik Elektro'];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \LogicException('Demo data is disabled in production.');
        }

        $nonDemoUsersExist = User::query()
            ->where(fn ($query) => $query->where('email', '!=', 'superadmin@eventra.test')->orWhere('role', '!=', 'super_admin'))
            ->exists();

        if ($nonDemoUsersExist || Campus::query()->exists() || EventCategory::query()->whereNotNull('campus_id')->exists() || Event::query()->exists() || EventRegistration::query()->exists() || Facility::query()->exists() || FacilitySchedule::query()->exists() || DB::table('notifications')->exists()) {
            throw new \LogicException('DemoDataSeeder requires an empty local application database. No demo rows were written.');
        }

        $this->copyAssets();
        $super = User::where('role', 'super_admin')->first();
        $cats = EventCategory::whereNull('campus_id')->get()->keyBy('slug');

        $defs = [
            ['name' => 'Universitas Nusantara Digital', 'username' => 'unad', 'city' => 'Yogyakarta', 'admin' => 'Rina Kusumawati', 'pre' => 'unad'],
            ['name' => 'Institut Teknologi Cakrawala', 'username' => 'itc', 'city' => 'Bandung', 'admin' => 'Hendra Gunawan', 'pre' => 'itc'],
        ];
        foreach ($defs as $i => $d) {
            $campus = Campus::create(['name' => $d['name'], 'username' => $d['username'], 'email' => "info@{$d['username']}.test", 'phone' => '0274-5550'.($i + 1).'0', 'address' => 'Jl. Pendidikan No. '.(10 + $i * 7), 'city' => $d['city'],
                'responsible_person' => $d['admin'], 'status' => 'approved', 'verified_by' => $super->id, 'verified_at' => now()->subDays(40 - $i)]);
            $admin = User::create(['campus_id' => $campus->id, 'name' => $d['admin'], 'email' => "admin.{$d['pre']}@eventra.test", 'username' => "admin_{$d['pre']}", 'password' => 'Eventra123', 'role' => 'admin_kampus', 'is_active' => true]);
            $students = collect();
            foreach (array_slice($this->names, $i * 8, 12) as $k => $n) {
                $slug = Str::slug($n, '.');
                $students->push(User::create(['campus_id' => $campus->id, 'name' => $n, 'email' => "$slug@{$d['pre']}.mhs.test", 'username' => str_replace('.', '_', $slug).$k, 'password' => 'Eventra123', 'role' => 'mahasiswa',
                    'nim' => (string) (2023100000 + $i * 1000 + $k + 1), 'study_program' => $this->prodi[$k % 6], 'phone' => '0812345'.str_pad((string) ($k + $i * 20), 5, '0', STR_PAD_LEFT), 'is_active' => true]));
            }
            $students->last()->update(['is_active' => false]); // satu akun nonaktif untuk demo
            $this->seedCampus($campus, $admin, $students, $cats, $i);
        }

        // Kampus pending & rejected (tanpa dokumen asli: berkas contoh)
        Storage::disk('local')->put('campus-documents/contoh-dokumen.pdf', "%PDF-1.1\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 120]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj 4 0 obj<</Length 62>>stream\nBT /F1 14 Tf 20 60 Td (Dokumen contoh - data demo EVENTRA) Tj ET\nendstream endobj 5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R/Size 6>>\n%%EOF");
        foreach ([
            ['Politeknik Samudra Raya', 'psr', 'Makassar', 'Andi Baso', 'pending', null],
            ['Akademi Mandiri Utama', 'amu', 'Medan', 'Siti Rahmah', 'rejected', 'Dokumen identitas tidak terbaca dan nomor izin tidak sesuai. Silakan daftar ulang dengan dokumen yang jelas.'],
        ] as [$n, $u, $c, $r, $st, $why]) {
            $campus = Campus::create(['name' => $n, 'username' => $u, 'email' => "info@$u.test", 'phone' => '0411-777000', 'address' => 'Jl. Merdeka No. 5', 'city' => $c, 'responsible_person' => $r,
                'identity_document' => 'campus-documents/contoh-dokumen.pdf', 'status' => $st, 'rejection_reason' => $why, 'verified_by' => $st === 'rejected' ? $super->id : null, 'verified_at' => $st === 'rejected' ? now()->subDays(3) : null]);
            User::create(['campus_id' => $campus->id, 'name' => $r, 'email' => "info@$u.test", 'username' => "admin_$u", 'password' => 'Eventra123', 'role' => 'admin_kampus', 'is_active' => false]);
        }
        NotificationService::toSuperAdmins('campus', 'Pendaftaran kampus baru', 'Politeknik Samudra Raya mengajukan pendaftaran.', route('super.campuses.index', ['status' => 'pending'], false));
    }

    private function copyAssets(): void
    {
        File::ensureDirectoryExists(storage_path('app/public/posters')); File::ensureDirectoryExists(storage_path('app/public/facilities'));
        foreach (File::files(database_path('seed_assets')) as $f) {
            $dir = str_starts_with($f->getFilename(), 'poster') ? 'posters' : 'facilities';
            File::copy($f->getPathname(), storage_path("app/public/$dir/".$f->getFilename()));
        }
    }

    private function seedCampus(Campus $campus, User $admin, $students, $cats, int $i): void
    {
        $fac = [];
        foreach ([
            ['Auditorium Utama', 'auditorium', 600, 'Gedung Rektorat Lt. 1', 'facility-auditorium'], ['Aula Serbaguna', 'aula', 350, 'Gedung Serbaguna', 'facility-aula'],
            ['Ruang Seminar A', 'ruang_seminar', 120, 'Gedung Fakultas Lt. 2', 'facility-ruang'], ['Ruang Pertemuan Dekanat', 'ruang_pertemuan', 40, 'Gedung Dekanat Lt. 3', 'facility-ruang'],
            ['Lapangan Utama', 'lapangan', 1000, 'Area Olahraga Kampus', 'facility-lapangan'], ['Ruang Kelas 201', 'ruang_kelas', 45, 'Gedung Kuliah Lt. 2', 'facility-ruang'],
        ] as $k => [$n, $t, $cap, $loc, $img]) {
            $fac[$t] = Facility::create(['campus_id' => $campus->id, 'name' => $n, 'type' => $t, 'capacity' => $cap, 'location' => $loc, 'photo' => "facilities/$img.svg",
                'description' => "$n dengan kapasitas $cap orang, dilengkapi sound system dan proyektor.", 'status' => $t === 'ruang_kelas' && $i === 0 ? 'maintenance' : 'available']);
        }

        $T = today();
        // [judul, kategori, fasilitas, offset hari, mulai, selesai, kuota, status, perlu_persetujuan, unggulan, lokasi]
        $events = [
            ['Seminar Nasional Transformasi Digital Kampus', 'seminar', 'auditorium', 12, '09:00', '12:00', 400, 'published', false, true],
            ['Workshop UI/UX Design dengan Figma', 'workshop', 'ruang_seminar', 6, '13:00', '16:30', 60, 'published', true, true],
            ['Kompetisi Hackathon 24 Jam', 'kompetisi', 'aula', 0, '00:01', '23:59', 150, 'ongoing', false, false],
            ['Festival Budaya Nusantara', 'festival', 'lapangan', 25, '10:00', '21:00', 800, 'published', false, true],
            ['Pameran Karya Mahasiswa Semester Ganjil', 'pameran', 'aula', 18, '09:00', '17:00', 300, 'published', false, false],
            ['Kuliah Umum Kewirausahaan Teknologi', 'seminar', 'ruang_seminar', -20, '10:00', '12:00', 100, 'completed', false, false],
            ['Pelatihan Penulisan Karya Ilmiah', 'workshop', 'ruang_pertemuan', -9, '09:00', '15:00', 35, 'completed', true, false],
            ['Lomba Debat Antar Program Studi', 'kompetisi', 'auditorium', 31, '08:30', '15:00', 120, 'draft', false, false],
            ['Konser Amal Mahasiswa', 'festival', 'lapangan', 9, '16:00', '21:00', 500, 'cancelled', false, false],
        ];
        $made = [];
        foreach ($events as $k => [$title, $cat, $f, $off, $st, $en, $quota, $status, $approval, $feat]) {
            $date = $T->copy()->addDays($off);
            $e = Event::create(['campus_id' => $campus->id, 'category_id' => $cats[$cat]->id, 'created_by' => $admin->id, 'title' => $title.($i === 1 ? ' — ITC' : ''), 'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
                'description' => "$title merupakan kegiatan resmi {$campus->name}. Peserta akan memperoleh materi, sertifikat kehadiran, dan kesempatan berjejaring dengan mahasiswa serta praktisi.\n\nAgenda: registrasi peserta, pembukaan, sesi inti, tanya jawab, dan penutupan.",
                'poster' => "posters/poster-$cat.svg", 'location' => $fac[$f]->name, 'event_date' => $date, 'start_time' => $st, 'end_time' => $en, 'quota' => $quota,
                'registration_deadline' => $date->copy()->setTimeFromTimeString($st)->subHours($status === 'ongoing' ? -1 : 12), 'requires_approval' => $approval, 'is_featured' => $feat,
                'status' => $status, 'published_at' => $status === 'draft' ? null : $date->copy()->subDays(30), 'cancel_reason' => $status === 'cancelled' ? 'Cuaca ekstrem dan perizinan keamanan belum lengkap.' : null]);
            $e->forceFill(['created_at' => now()->subDays(rand(2, 150)), 'updated_at' => now()])->saveQuietly();
            FacilitySchedule::create(['campus_id' => $campus->id, 'facility_id' => $fac[$f]->id, 'event_id' => $e->id, 'created_by' => $admin->id, 'title' => $title, 'use_date' => $date, 'start_time' => $st, 'end_time' => $en,
                'status' => $status === 'cancelled' ? 'cancelled' : ($status === 'completed' ? 'completed' : 'scheduled')]);
            $made[$k] = $e;
        }
        // Jadwal fasilitas non-event (rapat)
        FacilitySchedule::create(['campus_id' => $campus->id, 'facility_id' => $fac['ruang_pertemuan']->id, 'created_by' => $admin->id, 'title' => 'Rapat Koordinasi Panitia Event', 'use_date' => $T->copy()->addDays(3), 'start_time' => '10:00', 'end_time' => '12:00', 'status' => 'scheduled']);

        // Pendaftaran: sebar mahasiswa aktif ke event
        $active = $students->where('is_active', true)->values();
        foreach ([0 => 9, 1 => 6, 2 => 10, 3 => 5, 4 => 7, 5 => 8, 6 => 4] as $ei => $count) {
            foreach ($active->take($count) as $n => $s) {
                $e = $made[$ei]; $past = $e->status === 'completed';
                $status = 'registered'; $extra = [];
                if ($e->requires_approval) $status = $n % 3 === 0 ? 'registered' : ($past && $n % 2 ? 'attended' : 'approved');
                elseif ($past) $status = $n % 4 === 0 ? 'registered' : 'attended';
                if ($ei === 2 && $n % 2 === 0) $status = 'attended';
                if ($n === $count - 1 && $count > 5) $status = 'cancelled';
                $extra = $status === 'attended' ? ['attended_at' => $e->event_date] : ($status === 'cancelled' ? ['cancelled_at' => now()->subDays(2), 'cancel_reason' => 'Dibatalkan oleh mahasiswa'] : ($status === 'approved' ? ['approved_at' => now()->subDays(1)] : []));
                EventRegistration::create(['event_id' => $e->id, 'user_id' => $s->id, 'ticket_code' => 'EVT-'.strtoupper(Str::random(8)), 'status' => $status, 'registered_at' => now()->subDays(rand(1, 14))->subMinutes($n * 7)] + $extra);
            }
        }
        NotificationService::send($admin, 'system', 'Selamat datang di EVENTRA', 'Kampus Anda telah disetujui. Mulai kelola event dan fasilitas dari menu di samping.', null);
        foreach ($active->take(3) as $s) NotificationService::send($s, 'registration', 'Pendaftaran berhasil', 'Pendaftaran Anda pada Seminar Nasional Transformasi Digital Kampus tercatat.', null);
    }
}
