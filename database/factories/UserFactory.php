<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name'           => fake()->name(),
            'email'          => fake()->unique()->safeEmail(),
            // bcrypt dari kata "password"
            'password'       => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
            // role adalah kolom enum NOT NULL, wajib diisi
            'role'           => 'pegawai',
            'nip'            => fake()->numerify('####################'),
            'bagian'         => 'Sekretariat',
            'position'       => 'Staf Umum',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role'     => 'admin',
            'position' => 'Administrator',
        ]);
    }

    public function pegawai(): static
    {
        return $this->state(fn () => ['role' => 'pegawai']);
    }

    public function pimpinan(string $position = 'Kepala Bidang Pelatihan'): static
    {
        return $this->state(fn () => [
            'role'     => 'pimpinan',
            'position' => $position,
            'bagian'   => 'Bidang Pelatihan',
        ]);
    }

    public function kepalaDinas(): static
    {
        return $this->state(fn () => [
            'role'     => 'pimpinan',
            'position' => 'Kepala Dinas Tenaga Kerja',
            'bagian'   => 'Dinas Tenaga Kerja',
        ]);
    }
}