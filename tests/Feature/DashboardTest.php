<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_data_from_barangs_peminjaman_pengembalian_and_users(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $karyawan = User::factory()->create([
            'name' => 'Bima Perkasa',
            'departemen' => 'Divisi IT',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $laptop = Barang::create([
            'kode_barang' => 'MBP-01',
            'nama_barang' => 'MacBook Pro 15',
            'kategori' => 'Peralatan IT',
            'jumlah' => 4,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $kamera = Barang::create([
            'kode_barang' => 'CAM-01',
            'nama_barang' => 'Sony Alpha A7',
            'kategori' => 'Elektronik',
            'jumlah' => 2,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        Peminjaman::create([
            'kode_peminjaman' => 'REQ-1001',
            'user_id' => $karyawan->id,
            'barang_id' => $laptop->id,
            'jumlah' => 2,
            'tanggal_pinjam' => now()->subDays(2)->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Presentasi proyek',
            'status' => 'Dipinjam',
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(2),
        ]);

        Peminjaman::create([
            'kode_peminjaman' => 'REQ-1002',
            'user_id' => $karyawan->id,
            'barang_id' => $kamera->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(3)->toDateString(),
            'keperluan' => 'Dokumentasi rapat',
            'status' => 'Menunggu',
        ]);

        $selesai = Peminjaman::create([
            'kode_peminjaman' => 'REQ-1000',
            'user_id' => $karyawan->id,
            'barang_id' => $kamera->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(7)->toDateString(),
            'keperluan' => 'Liputan acara',
            'status' => 'Selesai',
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(10),
        ]);

        Pengembalian::create([
            'peminjaman_id' => $selesai->id,
            'verified_by' => $admin->id,
            'tanggal_kembali_aktual' => now()->subDays(7),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-777',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard SEPAK');
        $response->assertSee('MacBook Pro 15');
        $response->assertSee('Sony Alpha A7');
        $response->assertSee('REQ-1001');
        $response->assertSee('REQ-1002');
        $response->assertSee('REQ-1000');
        $response->assertSee('BAST-777');
        $response->assertSee('Bima Perkasa');
        $response->assertSee('Peralatan IT');
        $response->assertSee('Elektronik');
        $response->assertSee('1 menunggu · 0 terlambat');
    }
}
