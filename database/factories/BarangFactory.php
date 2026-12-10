<?php

namespace Database\Factories;

use App\Models\Barang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barang>
 */
class BarangFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode_barang' => strtoupper(fake()->unique()->bothify('BRG-###??')),
            'nomor_seri' => strtoupper(fake()->bothify('SN-######??')),
            'nama_barang' => fake()->words(3, true),
            'deskripsi' => fake()->sentence(),
            'kategori' => fake()->randomElement(['Peralatan IT', 'Elektronik', 'Furnitur']),
            'jumlah' => 5,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ];
    }
}
