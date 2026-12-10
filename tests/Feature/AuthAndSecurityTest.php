<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_landing_page_with_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('SEPAK');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_admin_can_login_and_view_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->get('/dashboard')->assertOk()->assertSee('Dashboard SEPAK');
    }

    public function test_karyawan_is_redirected_to_karyawan_dashboard(): void
    {
        $karyawan = User::factory()->create();

        $this->actingAs($karyawan)
            ->get('/dashboard')
            ->assertRedirect(route('dashboard.karyawan'));

        $this->actingAs($karyawan)
            ->get('/dashboard-karyawan')
            ->assertOk()
            ->assertSee($karyawan->name);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $inactive = User::factory()->inactive()->create();

        $response = $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_deactivated_mid_session_is_automatically_logged_out(): void
    {
        $karyawan = User::factory()->create(['is_active' => true]);

        $this->actingAs($karyawan);
        $karyawan->update(['is_active' => false]);

        $response = $this->get('/dashboard-karyawan');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_profile_update_cannot_escalate_role_or_quota(): void
    {
        $karyawan = User::factory()->create([
            'role' => 'karyawan',
            'kuota_pinjam' => 3,
        ]);

        $response = $this->actingAs($karyawan)->put('/profil', [
            'name' => 'Nama Baru',
            'departemen' => 'Divisi IT',
            'no_telepon' => '08123456789',
            'role' => 'admin',
            'kuota_pinjam' => 99,
            'is_active' => false,
        ]);

        $response->assertRedirect(route('profil.edit'));

        $karyawan->refresh();
        $this->assertSame('Nama Baru', $karyawan->name);
        $this->assertSame('karyawan', $karyawan->role);
        $this->assertSame(3, $karyawan->kuota_pinjam);
        $this->assertTrue($karyawan->is_active);
    }

    public function test_user_can_change_password_only_with_valid_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/profil/password', [
            'current_password' => 'salah123',
            'password' => 'baru123456',
            'password_confirmation' => 'baru123456',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/profil/password', [
            'current_password' => 'password',
            'password' => 'baru123456',
            'password_confirmation' => 'baru123456',
        ])->assertRedirect(route('profil.edit'));

        $this->assertTrue(Hash::check('baru123456', $user->fresh()->password));
    }

    public function test_all_seeded_pages_render_cleanly_for_guest_admin_and_karyawan(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@sepak.local')->firstOrFail();
        $karyawan = User::where('email', 'karyawan@sepak.local')->firstOrFail();

        foreach (['/', '/login', '/up'] as $uri) {
            $this->get($uri)->assertOk();
        }

        $adminPages = [
            '/dashboard',
            '/manajemen-barang',
            '/barang',
            '/katalog-barang',
            '/persetujuan-peminjaman',
            '/pengembalian-barang',
            '/jadwal-pengembalian',
            '/riwayat-peminjaman',
            '/manajemen-pengguna',
            '/profil',
            '/tentang',
        ];

        foreach ($adminPages as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }

        $karyawanPages = [
            '/dashboard-karyawan',
            '/status-barang',
            '/status-barang?tab=pengajuan',
            '/katalog-barang',
            '/formulir-peminjaman',
            '/permohonan',
            '/pengembalian-barang',
            '/jadwal-pengembalian',
            '/riwayat-peminjaman',
            '/profil',
            '/tentang',
        ];

        foreach ($karyawanPages as $uri) {
            $this->actingAs($karyawan)->get($uri)->assertOk();
        }
    }
}
