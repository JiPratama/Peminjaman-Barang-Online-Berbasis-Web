<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TentangKamiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_tentang_kami_page_with_four_member_slots(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('tentang-kami'));

        $response->assertOk();
        $response->assertSee('Tentang Kami');
        $response->assertSee('Tim Pengembang');
        $response->assertSee('Anggota 1');
        $response->assertSee('Anggota 2');
        $response->assertSee('Anggota 3');
        $response->assertSee('Anggota 4');
        $response->assertSee('Muzhaffar Fakih Danda');
        $response->assertSee('2450081005');
        $response->assertSee('Hanif Ibrahim');
        $response->assertSee('2450081017');
        $response->assertSee('Muhamad Aji Pratama');
        $response->assertSee('2450081024');
        $response->assertSee('Rofid Kamaludin');
        $response->assertSee('2450081040');
        $response->assertDontSee('Foto Anggota');
        $response->assertDontSee('Belum diisi');
        $response->assertSee(route('tentang-kami'), false);
    }

    public function test_guest_is_redirected_to_login_when_opening_tentang_kami_page(): void
    {
        $this->get(route('tentang-kami'))
            ->assertRedirect(route('login'));
    }
}
