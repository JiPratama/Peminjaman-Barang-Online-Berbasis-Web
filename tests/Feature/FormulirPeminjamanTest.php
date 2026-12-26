<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormulirPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_formulir_peminjaman_page(): void
    {
        $karyawan = User::factory()->create([
            'name' => 'Bima Arya',
            'departemen' => 'Divisi IT',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        Barang::create([
            'kode_barang' => 'LPT-01',
            'nama_barang' => 'MacBook Pro 15',
            'kategori' => 'Peralatan IT',
            'jumlah' => 3,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($karyawan)->get(route('formulir-peminjaman.index'));

        $response->assertOk();
        $response->assertSee('Formulir Peminjaman');
        $response->assertSee('Bima Arya');
        $response->assertSee('MacBook Pro 15');
        $response->assertSee(route('formulir-peminjaman.store'), false);
    }

    public function test_user_can_submit_peminjaman_form_successfully(): void
    {
        $karyawan = User::factory()->create([
            'name' => 'Sarah Wijaya',
            'departemen' => 'Divisi Keuangan',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'PRJ-01',
            'nama_barang' => 'Proyektor Epson',
            'kategori' => 'Elektronik',
            'jumlah' => 4,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $tanggalPinjam = now()->toDateString();
        $tanggalKembali = now()->addDays(3)->toDateString();

        $response = $this->actingAs($karyawan)->post(route('formulir-peminjaman.store'), [
            'nama_peminjam' => 'Rizky Pratama',
            'departemen' => 'Divisi Operasional',
            'kontak' => '081234567899',
            'barang_id' => $barang->id,
            'jumlah' => 2,
            'tanggal_pinjam' => $tanggalPinjam,
            'tanggal_kembali_rencana' => $tanggalKembali,
            'keperluan' => 'Rapat evaluasi triwulan.',
        ]);

        $response->assertRedirect(route('formulir-peminjaman.index'));
        $response->assertSessionHas('success');

        $peminjaman = Peminjaman::first();
        $this->assertNotNull($peminjaman);
        $this->assertSame($karyawan->id, $peminjaman->user_id);
        $this->assertSame('Rizky Pratama', $peminjaman->nama_peminjam);
        $this->assertSame('Divisi Operasional', $peminjaman->departemen);
        $this->assertSame('081234567899', $peminjaman->kontak);
        $this->assertSame($barang->id, $peminjaman->barang_id);
        $this->assertSame(2, (int) $peminjaman->jumlah);
        $this->assertSame('Menunggu', $peminjaman->status);
        $this->assertSame('Rapat evaluasi triwulan.', $peminjaman->keperluan);
        $this->assertLessThanOrEqual(10, strlen($peminjaman->kode_peminjaman));

        $this->actingAs($karyawan)
            ->get(route('formulir-peminjaman.index'))
            ->assertOk()
            ->assertDontSee('Daftar Pengajuan Peminjaman');

        $this->actingAs($karyawan)
            ->get(route('permohonan.index'))
            ->assertOk()
            ->assertSee('Rizky Pratama')
            ->assertSee('Divisi Operasional')
            ->assertSee('081234567899');
    }

    public function test_user_cannot_borrow_more_than_available_stock(): void
    {
        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'CAM-01',
            'nama_barang' => 'Kamera Sony',
            'kategori' => 'Elektronik',
            'jumlah' => 1,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($karyawan)
            ->from(route('formulir-peminjaman.index'))
            ->post(route('formulir-peminjaman.store'), [
                'nama_peminjam' => 'Tester',
                'barang_id' => $barang->id,
                'jumlah' => 3,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDay()->toDateString(),
                'keperluan' => 'Dokumentasi kegiatan.',
            ]);

        $response->assertRedirect(route('formulir-peminjaman.index'));
        $response->assertSessionHasErrors('jumlah');
        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_store_requires_keperluan_and_valid_dates(): void
    {
        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'FRN-01',
            'nama_barang' => 'Kursi Rapat',
            'kategori' => 'Furnitur',
            'jumlah' => 5,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($karyawan)
            ->from(route('formulir-peminjaman.index'))
            ->post(route('formulir-peminjaman.store'), [
                'nama_peminjam' => '',
                'barang_id' => $barang->id,
                'jumlah' => 1,
                'tanggal_pinjam' => now()->addDays(3)->toDateString(),
                'tanggal_kembali_rencana' => now()->toDateString(),
                'keperluan' => '',
            ]);

        $response->assertRedirect(route('formulir-peminjaman.index'));
        $response->assertSessionHasErrors(['nama_peminjam', 'tanggal_kembali_rencana', 'keperluan']);
        $this->assertDatabaseCount('peminjaman', 0);
    }
}
