<?php

namespace Tests\Feature\Employee;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Maskot attendance buatan sendiri: unggah, ganti, kembalikan ke bawaan,
 * validasi file, tampil di Home/Profile, dan akses hanya untuk pemiliknya.
 */
class ProfileMascotTest extends TestCase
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

    public function test_employee_can_upload_replace_and_reset_the_mascot(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user)
            ->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('a.png', 300, 300)])
            ->assertSessionHasNoErrors();

        $first = $user->fresh()->mascot_path;
        $this->assertNotNull($first);
        Storage::disk('local')->assertExists($first);

        $this->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('b.jpg', 300, 300)]);
        $second = $user->fresh()->mascot_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);

        $this->get(route('employee.profile.mascot.show'))->assertOk();

        $this->delete(route('employee.profile.mascot.destroy'))->assertRedirect();
        $this->assertNull($user->fresh()->mascot_path);
        Storage::disk('local')->assertMissing($second);
        $this->get(route('employee.profile.mascot.show'))->assertRedirect(asset('aset/wos-mood.webp'));
    }

    public function test_mascot_rejects_non_images_oversized_and_tiny_files(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user)
            ->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('mascot');

        $this->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('big.jpg', 300, 300)->size(3000)])
            ->assertSessionHasErrors('mascot');

        $this->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('tiny.png', 20, 20)])
            ->assertSessionHasErrors('mascot');

        $this->post(route('employee.profile.mascot.update'), [])->assertSessionHasErrors('mascot');

        $this->assertNull($user->fresh()->mascot_path);
    }

    public function test_home_shows_the_default_sprite_until_a_custom_mascot_is_uploaded(): void
    {
        $user = $this->p['aldora'];

        $html = $this->actingAs($user)->get(route('employee.home'))->assertOk()->getContent();
        $this->assertStringContainsString('moodMascot', $html);
        $this->assertStringNotContainsString('mood-custom', $html);

        $this->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('a.png', 300, 300)]);

        $html = $this->actingAs($user->fresh())->get(route('employee.home'))->assertOk()->getContent();
        $this->assertStringContainsString('mood-custom', $html);
        $this->assertStringContainsString(route('employee.profile.mascot.show'), $html);
        $this->assertStringNotContainsString('moodMascot', $html);
    }

    public function test_profile_page_has_the_mascot_card_with_upload_and_reset(): void
    {
        $user = $this->p['aldora'];

        $html = $this->actingAs($user)->get(route('employee.profile.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Maskot Attendance', $html);
        $this->assertStringContainsString('Upload Maskot', $html);
        $this->assertStringNotContainsString('Kembalikan ke Bawaan', $html);

        $this->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('a.png', 300, 300)]);

        $html = $this->actingAs($user->fresh())->get(route('employee.profile.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Ganti Maskot', $html);
        $this->assertStringContainsString('Kembalikan ke Bawaan', $html);
    }

    public function test_each_user_only_sees_their_own_mascot(): void
    {
        $this->actingAs($this->p['aldora'])
            ->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('a.png', 300, 300)]);

        $this->actingAs($this->p['gepeng'])->get(route('employee.profile.mascot.show'))
            ->assertRedirect(asset('aset/wos-mood.webp'));
    }

    public function test_mascot_cannot_be_opened_without_login(): void
    {
        $this->actingAs($this->p['aldora'])
            ->post(route('employee.profile.mascot.update'), ['mascot' => UploadedFile::fake()->image('a.png', 300, 300)]);
        Auth::logout();

        $this->get(route('employee.profile.mascot.show'))->assertRedirect(route('login'));
    }
}