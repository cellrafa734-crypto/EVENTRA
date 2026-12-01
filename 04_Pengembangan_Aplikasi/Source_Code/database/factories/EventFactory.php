<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $title = 'Seminar '.fake()->unique()->words(2, true);
        $date = now()->addDays(10);
        return ['title' => $title, 'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)), 'description' => 'Deskripsi kegiatan '.$title, 'location' => 'Aula Utama',
            'event_date' => $date->format('Y-m-d'), 'start_time' => '09:00', 'end_time' => '12:00', 'quota' => 50,
            'registration_deadline' => $date->copy()->subDay(), 'status' => 'published', 'published_at' => now()];
    }
}
