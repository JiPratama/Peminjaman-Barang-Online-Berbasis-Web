<?php

namespace Database\Factories;

use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pengembalian>
 */
class PengembalianFactory extends Factory
{
    public function definition(): array
    {
        return [
            'peminjaman_id' => Peminjaman::factory(),
            'verified_by' => User::factory()->admin(),
            'tanggal_kembali_aktual' => now(),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-'.fake()->unique()->numerify('#####'),
            'catatan_inspeksi' => fake()->sentence(),
        ];
    }
}
