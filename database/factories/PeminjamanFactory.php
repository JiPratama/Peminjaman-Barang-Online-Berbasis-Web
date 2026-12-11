<?php

namespace Database\Factories;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Peminjaman>
 */
class PeminjamanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode_peminjaman' => 'REQ-'.fake()->unique()->numerify('######'),
            'user_id' => User::factory(),
            'barang_id' => Barang::factory(),
            'jumlah' => 1,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(3)->toDateString(),
            'keperluan' => fake()->sentence(8),
            'status' => 'Menunggu',
            'approved_by' => null,
            'approved_at' => null,
            'catatan_admin' => null,
        ];
    }
}
