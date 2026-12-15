<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengembalianAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_returned_items_on_pengembalian_page(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Sarpras',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $karyawan = User::factory()->create([
            'name' => 'Bima Arya',
            'nip' => '19920514',
            'departemen' => 'Divisi IT',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'CAM-001',
            'nomor_seri' => 'SN-CAM-01',
            'nama_barang' => 'Kamera Sony Alpha',
            'kategori' => 'Elektronik',
            'jumlah' => 2,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $peminjaman = Peminjaman::create([
            'kode_peminjaman' => 'REQ-04989',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(5)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(1)->toDateString(),
            'keperluan' => 'Dokumentasi rapat kerja.',
            'status' => 'Selesai',
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(5),
        ]);

        Pengembalian::create([
            'peminjaman_id' => $peminjaman->id,
            'verified_by' => $admin->id,
            'tanggal_kembali_aktual' => now()->subHours(3),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-015',
            'catatan_inspeksi' => 'Lensa bersih dan baterai lengkap.',
        ]);

        $response = $this->actingAs($admin)->get(route('pengembalian-barang.index'));

        $response->assertOk();
        $response->assertSee('REQ-04989');
        $response->assertSee('BAST-015');
        $response->assertSee('Kamera Sony Alpha');
        $response->assertSee('Bima Arya');
        $response->assertSee('Admin Sarpras');
        $response->assertSee('Lensa bersih dan baterai lengkap.');
    }

    public function test_karyawan_cannot_access_admin_pengembalian_page(): void
    {
        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $this->actingAs($karyawan)
            ->get(route('pengembalian-barang.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_when_opening_pengembalian_page(): void
    {
        $this->get(route('pengembalian-barang.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_filter_returned_items_by_kondisi_and_search(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $karyawan = User::factory()->create([
            'name' => 'Anya Kirk',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $laptop = Barang::create([
            'kode_barang' => 'LPT-001',
            'nama_barang' => 'MacBook Pro 15',
            'kategori' => 'IT',
            'jumlah' => 2,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $proyektor = Barang::create([
            'kode_barang' => 'PRJ-002',
            'nama_barang' => 'Proyektor Epson',
            'kategori' => 'Elektronik',
            'jumlah' => 1,
            'kondisi' => 'Perlu Cek',
            'status' => 'Tersedia',
        ]);

        $p1 = Peminjaman::create([
            'kode_peminjaman' => 'REQ-01001',
            'user_id' => $karyawan->id,
            'barang_id' => $laptop->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(6)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(2)->toDateString(),
            'keperluan' => 'Presentasi',
            'status' => 'Selesai',
        ]);

        $p2 = Peminjaman::create([
            'kode_peminjaman' => 'REQ-01002',
            'user_id' => $karyawan->id,
            'barang_id' => $proyektor->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(4)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(1)->toDateString(),
            'keperluan' => 'Rapat',
            'status' => 'Selesai',
        ]);

        Pengembalian::create([
            'peminjaman_id' => $p1->id,
            'verified_by' => $admin->id,
            'tanggal_kembali_aktual' => now()->subDays(2),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-101',
        ]);

        Pengembalian::create([
            'peminjaman_id' => $p2->id,
            'verified_by' => $admin->id,
            'tanggal_kembali_aktual' => now()->subDay(),
            'kondisi_fisik' => 'Rusak Ringan',
            'aksesoris_lengkap' => false,
            'nomor_bast' => 'BAST-102',
        ]);

        $response = $this->actingAs($admin)->get(route('pengembalian-barang.index', [
            'kondisi' => 'Rusak Ringan',
            'search' => 'Epson',
        ]));

        $response->assertOk();
        $response->assertSee('REQ-01002');
        $response->assertSee('Proyektor Epson');
        $response->assertDontSee('REQ-01001');
    }

    public function test_admin_can_process_return_for_active_peminjaman(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'LNV-003',
            'nama_barang' => 'ThinkPad T14',
            'kategori' => 'IT',
            'jumlah' => 0,
            'kondisi' => 'Baik',
            'status' => 'Dalam Penguasaan',
        ]);

        $peminjaman = Peminjaman::create([
            'kode_peminjaman' => 'REQ-05008',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(3)->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Pengujian sistem',
            'status' => 'Dipinjam',
            'approved_by' => $admin->id,
            'approved_at' => now()->subDays(3),
        ]);

        $response = $this->actingAs($admin)->post(route('pengembalian-barang.kembalikan', $peminjaman), [
            'tanggal_kembali_aktual' => now()->format('Y-m-d\TH:i'),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => '1',
            'nomor_bast' => 'BAST-2026-01',
            'catatan_inspeksi' => 'Unit dan charger lengkap.',
        ]);

        $response->assertRedirect(route('pengembalian-barang.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('pengembalian', [
            'peminjaman_id' => $peminjaman->id,
            'verified_by' => $admin->id,
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => 1,
            'nomor_bast' => 'BAST-2026-01',
            'catatan_inspeksi' => 'Unit dan charger lengkap.',
        ]);

        $this->assertDatabaseHas('peminjaman', [
            'id' => $peminjaman->id,
            'status' => 'Selesai',
        ]);

        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'jumlah' => 1,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);
    }

    public function test_admin_dashboard_links_to_pengembalian_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee(route('pengembalian-barang.index'), false);
        $response->assertSee('Lihat Pengembalian Barang');
    }

    public function test_admin_cannot_process_return_twice_for_completed_peminjaman(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'LNV-004',
            'nama_barang' => 'Monitor Dell',
            'kategori' => 'IT',
            'jumlah' => 1,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $peminjaman = Peminjaman::create([
            'kode_peminjaman' => 'REQ-05009',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(4)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDay()->toDateString(),
            'keperluan' => 'Presentasi',
            'status' => 'Selesai',
        ]);

        Pengembalian::create([
            'peminjaman_id' => $peminjaman->id,
            'verified_by' => $admin->id,
            'tanggal_kembali_aktual' => now()->subDay(),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-999',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('pengembalian-barang.index'))
            ->post(route('pengembalian-barang.kembalikan', $peminjaman), [
                'tanggal_kembali_aktual' => now()->format('Y-m-d\TH:i'),
                'kondisi_fisik' => 'Baik',
                'aksesoris_lengkap' => '1',
            ]);

        $response->assertRedirect(route('pengembalian-barang.index'));
        $response->assertSessionHasErrors('status');
        $this->assertSame(1, Pengembalian::where('peminjaman_id', $peminjaman->id)->count());
    }
}
