<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAndConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_cannot_access_admin_routes(): void
    {
        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $this->actingAs($karyawan)->get(route('manajemen-barang.index'))->assertForbidden();
        $this->actingAs($karyawan)->post(route('manajemen-barang.store'), [])->assertForbidden();
        $this->actingAs($karyawan)->get(route('manajemen-pengguna.index'))->assertForbidden();
        $this->actingAs($karyawan)->post(route('manajemen-pengguna.store'), [])->assertForbidden();
        $this->actingAs($karyawan)->get(route('persetujuan-peminjaman.index'))->assertForbidden();
        $this->actingAs($karyawan)->get(route('pengembalian-barang.index'))->assertForbidden();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => false,
        ]);

        $response = $this->post(route('login.attempt'), [
            'email' => $inactive->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_riwayat_and_jadwal_pengembalian_scope_data_by_role(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $karyawan1 = User::factory()->create([
            'name' => 'Karyawan Satu',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $karyawan2 = User::factory()->create([
            'name' => 'Karyawan Dua',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'LPT-99',
            'nama_barang' => 'ThinkPad X1',
            'kategori' => 'Peralatan IT',
            'jumlah' => 5,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        Peminjaman::create([
            'kode_peminjaman' => 'REQ-9001',
            'user_id' => $karyawan1->id,
            'barang_id' => $barang->id,
            'nama_peminjam' => 'Karyawan Satu',
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDay()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(2)->toDateString(),
            'keperluan' => 'Tugas lapangan',
            'status' => 'Dipinjam',
        ]);

        Peminjaman::create([
            'kode_peminjaman' => 'REQ-9002',
            'user_id' => $karyawan2->id,
            'barang_id' => $barang->id,
            'nama_peminjam' => 'Karyawan Dua',
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDay()->toDateString(),
            'tanggal_kembali_rencana' => now()->addDays(3)->toDateString(),
            'keperluan' => 'Presentasi klien',
            'status' => 'Disetujui',
        ]);

        $selesai = Peminjaman::create([
            'kode_peminjaman' => 'REQ-9003',
            'user_id' => $karyawan2->id,
            'barang_id' => $barang->id,
            'nama_peminjam' => 'Karyawan Dua',
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(5)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDays(2)->toDateString(),
            'keperluan' => 'Audit internal',
            'status' => 'Selesai',
        ]);

        Pengembalian::create([
            'peminjaman_id' => $selesai->id,
            'verified_by' => $admin->id,
            'tanggal_kembali_aktual' => now()->subDays(2),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-9003',
        ]);

        $this->actingAs($karyawan1)
            ->get(route('jadwal-pengembalian.index'))
            ->assertOk()
            ->assertSee('REQ-9001')
            ->assertDontSee('REQ-9002');

        $this->actingAs($admin)
            ->get(route('jadwal-pengembalian.index'))
            ->assertOk()
            ->assertSee('REQ-9001')
            ->assertSee('REQ-9002');

        $this->actingAs($karyawan1)
            ->get(route('riwayat-peminjaman.index'))
            ->assertOk()
            ->assertDontSee('REQ-9003');

        $this->actingAs($admin)
            ->get(route('riwayat-peminjaman.index'))
            ->assertOk()
            ->assertSee('REQ-9003');
    }

    public function test_admin_can_manage_user_roles_quota_and_active_status(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('manajemen-pengguna.store'), [
            'nip' => '199501012025011001',
            'name' => 'Raka Pratama',
            'email' => 'raka@sepak.local',
            'role' => 'karyawan',
            'departemen' => 'Divisi Operasional',
            'no_telepon' => '081234567890',
            'kuota_pinjam' => 5,
            'is_active' => 1,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('manajemen-pengguna.index'));

        $user = User::where('email', 'raka@sepak.local')->firstOrFail();
        $this->assertSame('199501012025011001', $user->nip);
        $this->assertSame('karyawan', $user->role);
        $this->assertSame('Divisi Operasional', $user->departemen);
        $this->assertSame(5, (int) $user->kuota_pinjam);
        $this->assertTrue($user->is_active);

        $this->actingAs($admin)->put(route('manajemen-pengguna.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'karyawan',
            'kuota_pinjam' => 3,
            'is_active' => 0,
        ])->assertRedirect(route('manajemen-pengguna.index'))
            ->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_karyawan_cannot_exceed_loan_quota_and_can_cancel_pending_request(): void
    {
        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'kuota_pinjam' => 2,
            'is_active' => true,
        ]);

        $otherUser = User::factory()->create([
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'PRJ-88',
            'nama_barang' => 'Proyektor BenQ',
            'kategori' => 'Elektronik',
            'jumlah' => 10,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $this->actingAs($karyawan)
            ->from(route('formulir-peminjaman.index'))
            ->post(route('formulir-peminjaman.store'), [
                'nama_peminjam' => $karyawan->name,
                'barang_id' => $barang->id,
                'jumlah' => 3,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDay()->toDateString(),
                'keperluan' => 'Melebihi kuota.',
            ])
            ->assertRedirect(route('formulir-peminjaman.index'))
            ->assertSessionHasErrors('jumlah');

        $this->actingAs($karyawan)
            ->post(route('formulir-peminjaman.store'), [
                'nama_peminjam' => $karyawan->name,
                'barang_id' => $barang->id,
                'jumlah' => 2,
                'tanggal_pinjam' => now()->toDateString(),
                'tanggal_kembali_rencana' => now()->addDay()->toDateString(),
                'keperluan' => 'Sesuai kuota.',
            ])
            ->assertRedirect(route('formulir-peminjaman.index'));

        $peminjaman = Peminjaman::firstOrFail();

        $this->actingAs($otherUser)
            ->post(route('permohonan.batalkan', $peminjaman))
            ->assertForbidden();

        $this->actingAs($karyawan)
            ->post(route('permohonan.batalkan', $peminjaman))
            ->assertRedirect(route('permohonan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_katalog_profil_export_csv_and_cetak_bast_work(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $karyawan = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'LPT-55',
            'nama_barang' => 'Dell XPS 13',
            'kategori' => 'Peralatan IT',
            'jumlah' => 3,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $this->actingAs($karyawan)
            ->get(route('katalog-barang.index'))
            ->assertOk()
            ->assertSee('Dell XPS 13')
            ->assertSee('sidebar-karyawan', false);

        $this->actingAs($karyawan)
            ->get(route('profil.edit'))
            ->assertOk()
            ->assertSee('Profil Saya');

        $this->actingAs($karyawan)
            ->put(route('profil.update'), [
                'name' => 'Budi Santoso Updated',
                'departemen' => 'Divisi Keuangan',
                'no_telepon' => '081999888777',
            ])
            ->assertRedirect(route('profil.edit'));

        $this->assertSame('Budi Santoso Updated', $karyawan->fresh()->name);

        $selesai = Peminjaman::create([
            'kode_peminjaman' => 'REQ-5555',
            'user_id' => $karyawan->id,
            'barang_id' => $barang->id,
            'nama_peminjam' => 'Budi Santoso Updated',
            'jumlah' => 1,
            'tanggal_pinjam' => now()->subDays(3)->toDateString(),
            'tanggal_kembali_rencana' => now()->subDay()->toDateString(),
            'keperluan' => 'Audit tahunan',
            'status' => 'Selesai',
        ]);

        $pengembalian = Pengembalian::create([
            'peminjaman_id' => $selesai->id,
            'verified_by' => $admin->id,
            'tanggal_kembali_aktual' => now()->subDay(),
            'kondisi_fisik' => 'Baik',
            'aksesoris_lengkap' => true,
            'nomor_bast' => 'BAST-5555',
        ]);

        $exportResponse = $this->actingAs($admin)->get(route('riwayat-peminjaman.export'));
        $exportResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $exportResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('REQ-5555', $exportResponse->streamedContent());

        $this->actingAs($admin)
            ->get(route('pengembalian-barang.bast', $pengembalian))
            ->assertOk()
            ->assertSee('BERITA ACARA SERAH TERIMA PENGEMBALIAN BARANG')
            ->assertSee('BAST-5555');

        $this->actingAs($karyawan)
            ->get(route('pengembalian-barang.bast', $pengembalian))
            ->assertForbidden();
    }
}
