<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Logout: kembali ke halaman login, halaman terproteksi tertutup lagi, dan logout butuh login.
 */
class LogoutTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    public function test_logout_returns_to_login_and_blocks_protected_pages(): void
    {
        $user = $this->makeUser('karyawan');

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get('/app/home')->assertRedirect('/login');
    }

    public function test_logout_requires_login(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }
}
