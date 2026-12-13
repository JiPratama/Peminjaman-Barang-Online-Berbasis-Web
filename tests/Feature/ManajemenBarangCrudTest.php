<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenBarangCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_manajemen_barang_page_with_add_form(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Barang::create([
            'kode_barang' => 'IT-001',
            'nama_barang' => 'Laptop Dell',
            'kategori' => 'Peralatan IT',
            'jumlah' => 3,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($admin)->get(route('manajemen-barang.index'));

        $response->assertOk();
        $response->assertSee('Manajemen Barang');
        $response->assertSee('Tambah Barang');
        $response->assertSee(route('manajemen-barang.store'), false);
        $response->assertSee('Peralatan IT');
        $response->assertSee('Laptop Dell');
    }

    public function test_user_can_store_new_barang_from_form(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('manajemen-barang.store'), [
            '_form' => 'tambah',
            'kode_barang' => 'LPT-2026-01',
            'nomor_seri' => 'SN-DEL-881',
            'nama_barang' => 'Dell Latitude 5430',
            'deskripsi' => 'Core i7 RAM 16GB',
            'kategori' => 'Peralatan IT',
            'jumlah' => 5,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $response->assertRedirect(route('manajemen-barang.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('barangs', [
            'kode_barang' => 'LPT-2026-01',
            'nomor_seri' => 'SN-DEL-881',
            'nama_barang' => 'Dell Latitude 5430',
            'kategori' => 'Peralatan IT',
            'jumlah' => 5,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);
    }

    public function test_store_barang_validation_preserves_old_input_on_duplicate_code(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Barang::create([
            'kode_barang' => 'DUP-01',
            'nama_barang' => 'Barang Lama',
            'kategori' => 'Elektronik',
            'jumlah' => 2,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($admin)
            ->from(route('manajemen-barang.index'))
            ->post(route('manajemen-barang.store'), [
                '_form' => 'tambah',
                'kode_barang' => 'DUP-01',
                'nama_barang' => 'Barang Baru',
                'kategori' => 'Elektronik',
                'jumlah' => 4,
                'kondisi' => 'Baik',
                'status' => 'Tersedia',
            ]);

        $response->assertRedirect(route('manajemen-barang.index'));
        $response->assertSessionHasErrors('kode_barang');
        $response->assertSessionHasInput('_form', 'tambah');
        $response->assertSessionHasInput('nama_barang', 'Barang Baru');
    }

    public function test_user_can_update_and_delete_barang(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'UPD-01',
            'nama_barang' => 'Proyektor Lama',
            'kategori' => 'Elektronik',
            'jumlah' => 1,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $this->actingAs($admin)
            ->put(route('manajemen-barang.update', $barang), [
                '_form' => 'edit',
                '_edit_id' => $barang->id,
                'kode_barang' => 'UPD-01',
                'nama_barang' => 'Proyektor Baru',
                'kategori' => 'Elektronik',
                'jumlah' => 4,
                'kondisi' => 'Baik',
                'status' => 'Tersedia',
            ])
            ->assertRedirect(route('manajemen-barang.index'));

        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'nama_barang' => 'Proyektor Baru',
            'jumlah' => 4,
        ]);

        $this->actingAs($admin)
            ->delete(route('manajemen-barang.destroy', $barang))
            ->assertRedirect(route('manajemen-barang.index'));

        $this->assertDatabaseMissing('barangs', ['id' => $barang->id]);
    }
}
