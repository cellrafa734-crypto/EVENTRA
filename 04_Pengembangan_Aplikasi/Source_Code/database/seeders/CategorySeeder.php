<?php

namespace Database\Seeders;

use App\Models\EventCategory;
use Illuminate\Database\Seeder;
use LogicException;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('CategorySeeder is disabled in production. Existing categories were not changed.');
        }

        foreach ([
            ['Seminar', 'seminar', 'bi-mic', 'Seminar, kuliah umum, dan talkshow.'],
            ['Workshop', 'workshop', 'bi-tools', 'Pelatihan praktik dan lokakarya.'],
            ['Kompetisi', 'kompetisi', 'bi-trophy', 'Lomba, hackathon, dan kejuaraan.'],
            ['Festival', 'festival', 'bi-balloon', 'Festival seni, budaya, dan musik kampus.'],
            ['Pameran', 'pameran', 'bi-easel', 'Pameran karya, riset, dan produk mahasiswa.'],
        ] as [$n, $s, $i, $d]) {
            EventCategory::updateOrCreate(['campus_id' => null, 'slug' => $s], ['name' => $n, 'icon' => $i, 'description' => $d, 'is_active' => true]);
        }
    }
}