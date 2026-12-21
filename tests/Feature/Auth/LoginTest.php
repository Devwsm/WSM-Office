<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Halaman dan proses login: form, pesan error, pengalihan setelah login (Owner vs role lain,
 * URL tujuan semula), cookie "ingat saya", dan akun nonaktif.
 */
class LoginTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** Nama cookie "remember me" milik guard `web` (remember_web_<sha1 kelas SessionGuard>). */
    private function rememberCookieName(): string
    {
        return 'remember_web_' . sha1(SessionGuard::class);
    }

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_wrong_password_shows_error_message_and_stays_guest(): void
    {
        $user = $this->makeUser('karyawan');

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salah-total'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    public function test_unknown_email_and_missing_fields_are_rejected(): void
    {
        $this->post('/login', ['email' => 'tidak-ada@wsm.local', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->post('/login', ['email' => 'bukan-email', 'password' => 'x'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_owner_also_lands_on_app_mode_home_after_login(): void
    {
        $owner = $this->makeUser('owner');

        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect(route('employee.home'));

        $this->assertAuthenticatedAs($owner);
    }

    public function test_every_non_owner_role_lands_on_app_home_after_login(): void
    {
        foreach (['manajer', 'hrd', 'karyawan'] as $role) {
            $user = $this->makeUser($role);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route('employee.home'));

            $this->post('/logout');
        }
    }

    public function test_seeded_style_accounts_can_all_log_in_with_default_password(): void
    {
        $company = $this->company();

        foreach ($company as $key => $user) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
            $this->assertTrue(Auth::check() && Auth::id() === $user->id, "Akun {$key} gagal login");
            $this->post('/logout');
        }
    }

    public function test_after_login_user_returns_to_the_requested_app_mode_url(): void
    {
        $user = $this->makeUser('karyawan');

        $this->get('/app/riwayat')->assertRedirect('/login');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/app/riwayat'));
    }

    public function test_requested_url_outside_app_mode_is_ignored_so_login_lands_on_app_home(): void
    {
        $owner = $this->makeUser('owner');

        $this->get('/owner/pengaturan-kantor')->assertRedirect('/login');

        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect(route('employee.home'));
    }

    public function test_logged_in_user_cannot_see_login_form_again(): void
    {
        $user = $this->makeUser('karyawan');

        $this->actingAs($user)->get('/login')->assertRedirect();
    }

    public function test_remember_me_sets_a_remember_cookie_only_when_checked(): void
    {
        $user = $this->makeUser('karyawan');

        $with = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1']);
        $with->assertCookie($this->rememberCookieName());
        $this->assertNotEmpty($user->fresh()->remember_token);

        $this->post('/logout');

        $other = $this->makeUser('karyawan');
        $without = $this->post('/login', ['email' => $other->email, 'password' => 'password']);
        $without->assertCookieMissing($this->rememberCookieName());
    }

    public function test_deactivated_account_cannot_log_in_and_can_after_reactivation(): void
    {
        $user = $this->makeUser('karyawan');
        $user->delete(); // soft delete = "nonaktif"

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->restore();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }
}