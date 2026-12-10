<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_can_submit_loan_and_stock_and_quota_are_enforced(): void
    {
        $karyawan = User::factory()->create(['kuota_pinjam' => 2]);
        $barang = Barang::factory()->create(['jumlah' => 2, 'kondisi' => 'Baik', 'status' => 'Tersedia']);

        $this->actingAs($karyawan)
            ->get('/formulir-peminjaman')
            ->assertOk()
            ->assertSee($barang->nama_barang);

        $this->actingAs($karyawan)->post('/formulir-peminjaman', [
            'barang_id' => $barang->id,
            'jumlah' => 2,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Digunakan untuk presentasi rapat evaluasi proyek kuartal.',
        ])->assertRedirect(route('peminjaman.permohonan'));

        $this->assertDatabaseHas('peminjaman', [
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 2,
            'status' => 'Menunggu',
        ]);

        $this->assertSame('Sedang Diajukan', $barang->fresh()->status);

        // Quota now full (2/2), submitting another must fail
        $barangLain = Barang::factory()->create(['jumlah' => 5]);
        $this->actingAs($karyawan)->post('/formulir-peminjaman', [
            'barang_id' => $barangLain->id,
            'jumlah' => 1,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Pengajuan melebihi kuota karyawan yang diizinkan.',
        ])->assertSessionHasErrors('jumlah');
    }

    public function test_karyawan_can_cancel_own_pending_request_but_not_others(): void
    {
        $karyawan1 = User::factory()->create();
        $karyawan2 = User::factory()->create();
        $barang = Barang::factory()->create(['jumlah' => 2, 'status' => 'Sedang Diajukan']);

        $pinjaman = Peminjaman::factory()->create([
            'user_id' => $karyawan1->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'status' => 'Menunggu',
        ]);

        // Karyawan lain tidak boleh membatalkan
        $this->actingAs($karyawan2)
            ->delete("/permohonan/{$pinjaman->id}")
            ->assertForbidden();

        // Pemilik boleh membatalkan
        $this->actingAs($karyawan1)
            ->delete("/permohonan/{$pinjaman->id}")
            ->assertRedirect(route('peminjaman.permohonan'));

        $this->assertDatabaseMissing('peminjaman', ['id' => $pinjaman->id]);
        $this->assertSame('Tersedia', $barang->fresh()->status);
    }

    public function test_full_approval_handover_and_return_lifecycle(): void
    {
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->create(['kuota_pinjam' => 3]);
        $barang = Barang::factory()->create(['jumlah' => 1, 'kondisi' => 'Baik', 'status' => 'Sedang Diajukan']);

        $pinjaman = Peminjaman::factory()->create([
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'status' => 'Menunggu',
        ]);

        // 1. Admin approves
        $this->actingAs($admin)->put("/persetujuan-peminjaman/{$pinjaman->id}", [
            'status' => 'Disetujui',
            'catatan_admin' => 'Silakan ambil di pos sarpras lantai 2.',
        ])->assertSessionHas('success');

        $this->assertSame('Disetujui', $pinjaman->fresh()->status);
        $this->assertSame('Dalam Penguasaan', $barang->fresh()->status);

        // 2. Admin hands over item (Disetujui -> Dipinjam)
        $this->actingAs($admin)
            ->put("/persetujuan-peminjaman/{$pinjaman->id}/serah-terima")
            ->assertSessionHas('success');

        $this->assertSame('Dipinjam', $pinjaman->fresh()->status);

        // 3. Admin verifies return in good condition
        $this->actingAs($admin)->post("/pengembalian-barang/{$pinjaman->id}", [
            'tanggal_kembali_aktual' => now()->format('Y-m-d H:i:s'),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => 1,
            'nomor_bast' => 'BAST-TEST-001',
            'catatan_inspeksi' => 'Unit mulus dan lengkap.',
        ])->assertSessionHas('success');

        $this->assertSame('Selesai', $pinjaman->fresh()->status);
        $this->assertSame('Tersedia', $barang->fresh()->status);
        $this->assertDatabaseHas('pengembalian', [
            'peminjaman_id' => $pinjaman->id,
            'nomor_bast' => 'BAST-TEST-001',
            'kondisi_fisik' => 'Baik',
        ]);
    }

    public function test_return_with_lost_item_decrements_barang_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->create();
        $barang = Barang::factory()->create(['jumlah' => 3, 'kondisi' => 'Baik', 'status' => 'Tersedia']);

        $pinjaman = Peminjaman::factory()->create([
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'status' => 'Dipinjam',
        ]);

        $this->actingAs($admin)->post("/pengembalian-barang/{$pinjaman->id}", [
            'kondisi_fisik' => 'Hilang',
            'aksesoris_lengkap' => 0,
            'catatan_inspeksi' => 'Unit hilang saat dinas luar.',
        ])->assertSessionHas('success');

        $this->assertSame(2, $barang->fresh()->jumlah);
        $this->assertSame('Tersedia', $barang->fresh()->status);
    }

    public function test_overdue_loans_are_automatically_marked_terlambat_and_rendered_on_jadwal(): void
    {
        $karyawan = User::factory()->create();
        $barang = Barang::factory()->create();

        $pinjaman = Peminjaman::factory()->create([
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'tanggal_pinjam' => now()->subDays(5)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(1)->toDateString(),
            'status' => 'Dipinjam',
        ]);

        $response = $this->actingAs($karyawan)->get('/jadwal-pengembalian');

        $response->assertOk();
        $response->assertSee($pinjaman->kode_peminjaman);
        $response->assertDontSee('@extends');
        $this->assertSame('Terlambat', $pinjaman->fresh()->status);
    }

    public function test_karyawan_cannot_see_other_users_records_or_access_admin_actions(): void
    {
        $karyawan1 = User::factory()->create();
        $karyawan2 = User::factory()->create();
        $barang = Barang::factory()->create();

        $otherLoan = Peminjaman::factory()->create([
            'kode_peminjaman' => 'REQ-999111',
            'user_id' => $karyawan2->id,
            'barang_id' => $barang->id,
            'status' => 'Selesai',
        ]);

        $this->actingAs($karyawan1)
            ->get('/riwayat-peminjaman')
            ->assertOk()
            ->assertDontSee('REQ-999111');

        $this->actingAs($karyawan1)->get('/persetujuan-peminjaman')->assertForbidden();
        $this->actingAs($karyawan1)->put("/persetujuan-peminjaman/{$otherLoan->id}", ['status' => 'Disetujui'])->assertForbidden();
        $this->actingAs($karyawan1)->post("/pengembalian-barang/{$otherLoan->id}", [
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => 1,
        ])->assertForbidden();
        $this->actingAs($karyawan1)->get('/riwayat-peminjaman/export')->assertForbidden();
    }

    public function test_admin_can_export_csv_with_formula_injection_neutralized(): void
    {
        $admin = User::factory()->admin()->create();
        $karyawan = User::factory()->create(['name' => '=SUM(A1:A5)']);
        $barang = Barang::factory()->create();

        Peminjaman::factory()->create([
            'kode_peminjaman' => 'REQ-777888',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'status' => 'Ditolak',
            'catatan_admin' => '+cmd|calc',
        ]);

        $response = $this->actingAs($admin)->get('/riwayat-peminjaman/export');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A5)", $csv);
        $this->assertStringContainsString("'+cmd|calc", $csv);
    }
}
