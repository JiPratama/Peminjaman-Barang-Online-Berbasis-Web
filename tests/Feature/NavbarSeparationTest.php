<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_render_admin_navbar_and_exclude_karyawan_only_menus(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin SEPAK',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('sidebar-admin', false);
        $response->assertSee('Dashboard Admin');
        $response->assertSee('Manajemen Barang');
        $response->assertSee('Manajemen Pengguna');
        $response->assertSee('Persetujuan Peminjaman');
        $response->assertSee('Pengembalian Barang');
        $response->assertSee('Jadwal Pengembalian');
        $response->assertSee('Laporan Peminjaman');
        $response->assertSee('Tentang Kami');
        $response->assertDontSee('sidebar-karyawan', false);
        $response->assertDontSee('Permohonan Saya');

        $this->actingAs($admin)
            ->get(route('jadwal-pengembalian.index'))
            ->assertOk()
            ->assertSee('sidebar-admin', false);

        $this->actingAs($admin)
            ->get(route('riwayat-peminjaman.index'))
            ->assertOk()
            ->assertSee('sidebar-admin', false);

        $this->actingAs($admin)
            ->get(route('tentang-kami'))
            ->assertOk()
            ->assertSee('sidebar-admin', false);
    }

    public function test_karyawan_pages_render_karyawan_navbar_and_exclude_admin_only_menus(): void
    {
        $karyawan = User::factory()->create([
            'name' => 'Karyawan SEPAK',
            'departemen' => 'Divisi Operasional',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $this->actingAs($karyawan)
            ->get(route('dashboard'))
            ->assertRedirect(route('dashboard.karyawan'));

        $response = $this->actingAs($karyawan)->get(route('dashboard.karyawan'));

        $response->assertOk();
        $response->assertSee('sidebar-karyawan', false);
        $response->assertSee('Dashboard Saya');
        $response->assertSee('Ajukan Peminjaman');
        $response->assertSee('Permohonan Saya');
        $response->assertSee('Jadwal Pengembalian');
        $response->assertSee('Riwayat Peminjaman');
        $response->assertSee('Tentang Kami');
        $response->assertSee('Divisi Operasional');
        $response->assertDontSee('sidebar-admin', false);
        $response->assertDontSee('Manajemen Barang');
        $response->assertDontSee('Manajemen Pengguna');
        $response->assertDontSee('Persetujuan Peminjaman');
        $response->assertDontSee('Pengembalian Barang');

        $this->actingAs($karyawan)
            ->get(route('formulir-peminjaman.index'))
            ->assertOk()
            ->assertSee('sidebar-karyawan', false);

        $this->actingAs($karyawan)
            ->get(route('permohonan.index'))
            ->assertOk()
            ->assertSee('Permohonan Saya')
            ->assertSee('sidebar-karyawan', false);

        $this->actingAs($karyawan)
            ->get(route('jadwal-pengembalian.index'))
            ->assertOk()
            ->assertSee('sidebar-karyawan', false);

        $this->actingAs($karyawan)
            ->get(route('riwayat-peminjaman.index'))
            ->assertOk()
            ->assertSee('sidebar-karyawan', false);

        $this->actingAs($karyawan)
            ->get(route('tentang-kami'))
            ->assertOk()
            ->assertSee('sidebar-karyawan', false);
    }
}
