<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenBarangTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_is_forbidden_from_managing_barang(): void
    {
        $karyawan = User::factory()->create();
        $barang = Barang::factory()->create();

        $this->actingAs($karyawan)->get('/manajemen-barang')->assertForbidden();
        $this->actingAs($karyawan)->get('/barang')->assertForbidden();
        $this->actingAs($karyawan)->post('/manajemen-barang', [
            'kode_barang' => 'HACK-01',
            'nama_barang' => 'Barang Illegal',
            'kategori' => 'IT',
            'jumlah' => 1,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ])->assertForbidden();
        $this->actingAs($karyawan)->put("/manajemen-barang/{$barang->id}", [
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => 'Diubah Karyawan',
            'kategori' => $barang->kategori,
            'jumlah' => 1,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ])->assertForbidden();
        $this->actingAs($karyawan)->delete("/manajemen-barang/{$barang->id}")->assertForbidden();
    }

    public function test_karyawan_can_browse_katalog_barang(): void
    {
        $karyawan = User::factory()->create();
        $barang = Barang::factory()->create(['nama_barang' => 'Laptop Katalog Uji']);

        $this->actingAs($karyawan)
            ->get('/katalog-barang')
            ->assertOk()
            ->assertSee('Laptop Katalog Uji');
    }

    public function test_karyawan_can_view_status_barang_availability_and_own_requests_tab(): void
    {
        $karyawan1 = User::factory()->create();
        $karyawan2 = User::factory()->create();

        $barangTersedia = Barang::factory()->create([
            'nama_barang' => 'Proyektor Siap Pakai',
            'jumlah' => 2,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $barangDipinjamPenuh = Barang::factory()->create([
            'nama_barang' => 'Kamera Dipinjam Penuh',
            'jumlah' => 1,
            'kondisi' => 'Baik',
            'status' => 'Dalam Penguasaan',
        ]);

        $tglKembali = now()->addDays(4)->startOfDay();

        Peminjaman::factory()->create([
            'kode_peminjaman' => 'REQ-111222',
            'user_id' => $karyawan2->id,
            'barang_id' => $barangDipinjamPenuh->id,
            'jumlah' => 1,
            'tanggal_kembali_rencana' => $tglKembali->toDateString(),
            'status' => 'Dipinjam',
        ]);

        Peminjaman::factory()->create([
            'kode_peminjaman' => 'REQ-333444',
            'user_id' => $karyawan1->id,
            'barang_id' => $barangTersedia->id,
            'jumlah' => 1,
            'status' => 'Menunggu',
        ]);

        $this->actingAs($karyawan1)
            ->get('/status-barang')
            ->assertOk()
            ->assertSee('Proyektor Siap Pakai')
            ->assertSee('Pinjam Barang Ini')
            ->assertSee('Kamera Dipinjam Penuh')
            ->assertSee('Sedang Dipinjam Penuh')
            ->assertSee($tglKembali->format('d-m-Y'));

        $this->actingAs($karyawan1)
            ->get('/status-barang?status=Tersedia')
            ->assertOk()
            ->assertSee('Proyektor Siap Pakai')
            ->assertDontSee('Kamera Dipinjam Penuh');

        $this->actingAs($karyawan1)
            ->get('/status-barang?tab=pengajuan')
            ->assertOk()
            ->assertSee('REQ-333444')
            ->assertDontSee('REQ-111222');
    }

    public function test_admin_can_create_update_and_delete_unused_barang(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/manajemen-barang', [
            'kode_barang' => 'IT-2026-01',
            'nomor_seri' => 'SN-998877',
            'nama_barang' => 'ThinkPad X1 Carbon',
            'deskripsi' => 'RAM 16GB SSD 1TB',
            'kategori' => 'Peralatan IT',
            'jumlah' => 5,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ])->assertRedirect(route('manajemen-barang.index'));

        $barang = Barang::where('kode_barang', 'IT-2026-01')->firstOrFail();

        $this->actingAs($admin)->put("/manajemen-barang/{$barang->id}", [
            'kode_barang' => 'IT-2026-01',
            'nomor_seri' => 'SN-998877',
            'nama_barang' => 'ThinkPad X1 Carbon Gen 12',
            'deskripsi' => 'RAM 32GB SSD 1TB',
            'kategori' => 'Peralatan IT',
            'jumlah' => 6,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ])->assertRedirect(route('manajemen-barang.index'));

        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'nama_barang' => 'ThinkPad X1 Carbon Gen 12',
            'jumlah' => 6,
        ]);

        $this->actingAs($admin)
            ->delete("/manajemen-barang/{$barang->id}")
            ->assertRedirect(route('manajemen-barang.index'));

        $this->assertDatabaseMissing('barangs', ['id' => $barang->id]);
    }

    public function test_admin_cannot_delete_barang_with_peminjaman_history(): void
    {
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->create();
        $barang = Barang::factory()->create(['jumlah' => 3]);

        Peminjaman::factory()->create([
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'status' => 'Selesai',
        ]);

        $this->actingAs($admin)
            ->delete("/manajemen-barang/{$barang->id}")
            ->assertRedirect(route('manajemen-barang.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('barangs', ['id' => $barang->id]);
    }

    public function test_admin_cannot_reduce_jumlah_below_active_loaned_quantity(): void
    {
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->create();
        $barang = Barang::factory()->create(['jumlah' => 5]);

        Peminjaman::factory()->create([
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'status' => 'Dipinjam',
        ]);

        $this->actingAs($admin)
            ->put("/manajemen-barang/{$barang->id}", [
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $barang->nama_barang,
                'kategori' => $barang->kategori,
                'jumlah' => 2,
                'kondisi' => 'Baik',
                'status' => 'Tersedia',
            ])
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(5, $barang->fresh()->jumlah);
    }

    public function test_barang_validation_rejects_invalid_kondisi_and_status(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/manajemen-barang', [
            'kode_barang' => 'BAD-001',
            'nama_barang' => 'Barang Tidak Valid',
            'kategori' => 'IT',
            'jumlah' => 1,
            'kondisi' => 'Hancur Total',
            'status' => 'Status Sembarangan',
        ])->assertSessionHasErrors(['kondisi', 'status']);
    }

    public function test_admin_can_create_kategori(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/kategori', [
            'nama_kategori' => 'Audio Visual',
            'deskripsi' => 'Mikrofon dan speaker rapat',
        ])->assertRedirect(route('manajemen-barang.index'));

        $this->assertDatabaseHas('kategori', ['nama_kategori' => 'Audio Visual']);
    }
}
