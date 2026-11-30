<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Ganti password oleh pengguna sendiri: validasi password lama/baru dan login dengan
 * password baru saja.
 */
class ChangePasswordTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    public function test_change_password_rejects_wrong_current_short_and_unconfirmed(): void
    {
        $user = $this->makeUser('karyawan');

        $this->actingAs($user)->patch('/app/profile/password', [
            'current_password' => 'salah',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->patch('/app/profile/password', [
            'current_password' => 'password',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->actingAs($user)->patch('/app/profile/password', [
            'current_password' => 'password',
            'password' => 'passwordbaru',
            'password_confirmation' => 'beda-sekali',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password), 'Password tidak boleh berubah kalau validasi gagal.');
    }

    public function test_change_password_success_allows_login_with_new_password_only(): void
    {
        $user = $this->makeUser('karyawan');

        $this->actingAs($user)->patch('/app/profile/password', [
            'current_password' => 'password',
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertSessionHas('status')->assertRedirect()->assertSessionHasNoErrors();

        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'passwordbaru123'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }
}
