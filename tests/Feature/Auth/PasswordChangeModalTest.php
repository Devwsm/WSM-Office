<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Ganti password lewat modal di profil: tetap berfungsi, modal terbuka lagi saat gagal,
 * dan terbuka otomatis untuk password sementara.
 */
class PasswordChangeModalTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        Storage::fake('local');
        Storage::fake('public');
        $this->p = $this->company();
    }

    public function test_password_change_through_the_modal_works_and_reopens_on_failure(): void
    {
        $user = $this->p['aldora'];

        $page = $this->actingAs($user)->get(route('employee.profile.index'));
        $page->assertSee('password-modal-title', false)->assertSee('open: false', false);

        $this->from(route('employee.profile.index'))
            ->followingRedirects()
            ->patch(route('employee.profile.password'), ['current_password' => 'salah', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])
            ->assertSee('open: true', false)
            ->assertSee('Password saat ini salah.');

        $this->patch(route('employee.profile.password'), ['current_password' => 'password', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('passwordbaru1', $user->fresh()->password));
    }

    public function test_temporary_password_opens_the_modal_immediately(): void
    {
        $user = $this->p['aldora'];
        $user->update(['must_change_password' => true]);

        $this->actingAs($user)->get(route('employee.profile.index'))->assertOk()->assertSee('open: true', false);
    }
}
