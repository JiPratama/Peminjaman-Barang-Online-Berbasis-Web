<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersetujuanPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_persetujuan_page_with_real_user_and_barang_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $karyawan = User::factory()->create([
            'name' => 'Bima Arya',
            'departemen' => 'Divisi IT',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'LPT-01',
            'nama_barang' => 'MacBook Pro 15',
            'kategori' => 'Peralatan IT',
            'jumlah' => 3,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        Peminjaman::create([
            'kode_peminjaman' => 'REQ-00011',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Presentasi proyek.',
            'status' => 'Menunggu',
        ]);

        $response = $this->actingAs($admin)->get(route('persetujuan-peminjaman.index'));

        $response->assertOk();
        $response->assertSee('REQ-00011');
        $response->assertSee('Bima Arya');
        $response->assertSee('MacBook Pro 15');
        $response->assertSee('Setujui');
        $response->assertSee('Tolak');
        $response->assertSee('Detail');
        $response->assertSee('Edit');
        $response->assertSee('Hapus');
    }

    public function test_karyawan_is_forbidden_from_persetujuan_page_and_actions(): void
    {
        $karyawan = User::factory()->create(['role' => 'karyawan', 'is_active' => true]);

        $this->actingAs($karyawan)
            ->get(route('persetujuan-peminjaman.index'))
            ->assertForbidden();
    }

    public function test_admin_can_approve_and_reject_menunggu_peminjaman(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $karyawan = User::factory()->create(['role' => 'karyawan', 'is_active' => true]);

        $barang = Barang::create([
            'kode_barang' => 'PRJ-01',
            'nama_barang' => 'Proyektor Epson',
            'kategori' => 'Elektronik',
            'jumlah' => 2,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $p1 = Peminjaman::create([
            'kode_peminjaman' => 'REQ-00021',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 2,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Rapat besar.',
            'status' => 'Menunggu',
        ]);

        $p2 = Peminjaman::create([
            'kode_peminjaman' => 'REQ-00022',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Rapat kecil.',
            'status' => 'Menunggu',
        ]);

        $this->actingAs($admin)
            ->post(route('persetujuan-peminjaman.setujui', $p1), ['catatan_admin' => 'Silakan ambil di sarpras'])
            ->assertRedirect(route('persetujuan-peminjaman.index'));

        $this->assertDatabaseHas('peminjaman', [
            'id' => $p1->id,
            'status' => 'Disetujui',
            'approved_by' => $admin->id,
            'catatan_admin' => 'Silakan ambil di sarpras',
        ]);
        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'jumlah' => 0,
            'status' => 'Dalam Penguasaan',
        ]);

        $this->actingAs($admin)
            ->post(route('persetujuan-peminjaman.tolak', $p2), ['catatan_admin' => 'Stok habis'])
            ->assertRedirect(route('persetujuan-peminjaman.index'));

        $this->assertDatabaseHas('peminjaman', [
            'id' => $p2->id,
            'status' => 'Ditolak',
            'approved_by' => $admin->id,
            'catatan_admin' => 'Stok habis',
        ]);
    }

    public function test_admin_can_create_update_and_delete_peminjaman_from_persetujuan_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $karyawan = User::factory()->create(['role' => 'karyawan', 'is_active' => true]);

        $barang = Barang::create([
            'kode_barang' => 'CAM-01',
            'nama_barang' => 'Kamera Sony',
            'kategori' => 'Elektronik',
            'jumlah' => 5,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        // Create directly as Disetujui
        $this->actingAs($admin)
            ->post(route('persetujuan-peminjaman.store'), [
                '_form' => 'tambah',
                'user_id' => $karyawan->id,
                'barang_id' => $barang->id,
                'jumlah' => 2,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(3)->toDateString(),
                'status' => 'Disetujui',
                'keperluan' => 'Liputan acara kantor.',
                'catatan_admin' => 'Diserahkan langsung.',
            ])
            ->assertRedirect(route('persetujuan-peminjaman.index'));

        $peminjaman = Peminjaman::firstOrFail();
        $this->assertSame(3, $barang->fresh()->jumlah);

        // Update jumlah from 2 to 3
        $this->actingAs($admin)
            ->put(route('persetujuan-peminjaman.update', $peminjaman), [
                '_form' => 'edit',
                '_edit_id' => $peminjaman->id,
                'user_id' => $karyawan->id,
                'barang_id' => $barang->id,
                'jumlah' => 3,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDays(4)->toDateString(),
                'status' => 'Dipinjam',
                'keperluan' => 'Liputan acara kantor diperpanjang.',
                'catatan_admin' => 'Unit ditambah 1.',
            ])
            ->assertRedirect(route('persetujuan-peminjaman.index'));

        $this->assertDatabaseHas('peminjaman', [
            'id' => $peminjaman->id,
            'jumlah' => 3,
            'status' => 'Dipinjam',
        ]);
        $this->assertSame(2, $barang->fresh()->jumlah);

        // Delete active loan restores stock back to 5
        $this->actingAs($admin)
            ->delete(route('persetujuan-peminjaman.destroy', $peminjaman))
            ->assertRedirect(route('persetujuan-peminjaman.index'));

        $this->assertDatabaseMissing('peminjaman', ['id' => $peminjaman->id]);
        $this->assertSame(5, $barang->fresh()->jumlah);
        $this->assertSame('Tersedia', $barang->fresh()->status);
    }
}
