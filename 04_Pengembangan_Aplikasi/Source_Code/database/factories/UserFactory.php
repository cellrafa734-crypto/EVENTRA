<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        $n = fake()->unique()->numerify('##########');
        return [
            'campus_id' => null, 'name' => fake()->name(), 'email' => 'user'.$n.'@example.test', 'username' => 'user'.$n,
            'password' => 'Password123', 'role' => 'mahasiswa', 'nim' => $n, 'study_program' => 'Teknik Informatika',
            'phone' => '08'.fake()->numerify('##########'), 'is_active' => true, 'email_verified_at' => now(), 'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static { return $this->state(['role' => 'super_admin', 'campus_id' => null, 'nim' => null, 'study_program' => null]); }
    public function adminKampus(): static { return $this->state(['role' => 'admin_kampus', 'nim' => null, 'study_program' => null]); }
    public function inactive(): static { return $this->state(['is_active' => false]); }
}
