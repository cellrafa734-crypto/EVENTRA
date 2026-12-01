<?php

namespace Database\Factories;

use App\Models\Campus;
use Illuminate\Database\Eloquent\Factories\Factory;

class CampusFactory extends Factory
{
    protected $model = Campus::class;

    public function definition(): array
    {
        $n = fake()->unique()->numerify('####');
        return ['name' => 'Kampus Uji '.$n, 'username' => 'kampus'.$n, 'email' => 'kampus'.$n.'@example.test', 'phone' => '0274123456', 'address' => 'Jl. Pendidikan No. 1', 'city' => 'Yogyakarta',
            'responsible_person' => fake()->name(), 'status' => 'approved'];
    }

    public function pending(): static { return $this->state(['status' => 'pending']); }
}
