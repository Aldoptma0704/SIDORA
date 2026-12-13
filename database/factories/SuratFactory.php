<?php

namespace Database\Factories;

use App\Models\Surat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class SuratFactory extends Factory
{
    protected $model = Surat::class;

    public function definition()
    {
        return [
            'judul'    => $this->faker->sentence,
            'isi'      => $this->faker->paragraph,
            'user_id'  => User::factory(),
            'jenis'    => 'keluar',
            // 'status' tidak ada di $fillable model, tetapi factory mengisinya
            // dalam mode unguarded sehingga nilai ini tetap tersimpan.
            'status'   => 'draft',
            // Nilai 'sifat' mengikuti validasi di Admin\SuratController (Biasa/Segera/Rahasia/Sangat Rahasia).
            'sifat'    => 'Biasa',
            'lampiran' => '-',
            'tujuan'   => 'Kepala Dinas',
            // Bila muncul error "Field 'xxx' doesn't have a default value",
            // tambahkan kolom itu di sini (cek migrasi tabel surats).
        ];
    }

    public function menunggu(): static
    {
        return $this->state(fn () => ['status' => 'menunggu']);
    }

    public function disetujui(): static
    {
        return $this->state(fn () => ['status' => 'disetujui']);
    }

    public function ditolak(): static
    {
        return $this->state(fn () => ['status' => 'ditolak']);
    }

    public function masuk(): static
    {
        return $this->state(fn () => ['jenis' => 'masuk']);
    }
}