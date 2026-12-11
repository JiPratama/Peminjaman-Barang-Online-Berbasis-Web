<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenPenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_cannot_access_user_management(): void
    {
        $karyawan = User::factory()->create();

        $this->actingAs($karyawan)->get('/manajemen-pengguna')->assertForbidden();
        $this->actingAs($karyawan)->post('/manajemen-pengguna', [])->assertForbidden();
    }

    public function test_admin_can_create_update_and_toggle_user_status(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/manajemen-pengguna', [
            'nip' => '199901012025011001',
            'name' => 'Raka Pratama',
            'email' => 'raka@sepak.local',
            'role' => 'karyawan',
            'departemen' => 'Operasional',
            'no_telepon' => '081200001111',
            'kuota_pinjam' => 4,
            'is_active' => 1,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('pengguna.index'));

        $target = User::where('email', 'raka@sepak.local')->firstOrFail();

        $this->actingAs($admin)
            ->patch("/manajemen-pengguna/{$target->id}/toggle-active")
            ->assertRedirect(route('pengguna.index'));

        $this->assertFalse($target->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch("/manajemen-pengguna/{$admin->id}/toggle-active")
            ->assertRedirect(route('pengguna.index'))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);

        $this->actingAs($admin)->put("/manajemen-pengguna/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'karyawan',
            'kuota_pinjam' => 3,
            'is_active' => 0,
        ])->assertRedirect(route('pengguna.index'))->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }
}
