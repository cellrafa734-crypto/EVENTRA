<?php

namespace Database\Factories;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacilityFactory extends Factory
{
    protected $model = Facility::class;

    public function definition(): array
    {
        return ['name' => 'Aula '.fake()->unique()->word(), 'type' => 'aula', 'capacity' => 200, 'location' => 'Gedung A Lt. 1', 'status' => 'available'];
    }
}
