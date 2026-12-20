<?php

namespace Tests\Feature\Employee;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Foto profil: unggah, ganti, hapus, validasi file, dan akses tanpa login.
 */
class ProfilePhotoTest extends TestCase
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

    /** Disk `local` palsu dengan tipe FilesystemAdapter, supaya assertExists/assertMissing dikenali editor. */
    private function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk;
    }

    public function test_employee_can_upload_replace_and_delete_a_profile_photo(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user)
            ->post(route('employee.profile.avatar.update'), ['photo' => UploadedFile::fake()->image('a.jpg', 200, 200)])
            ->assertSessionHasNoErrors();

        $first = $user->fresh()->avatar_path;
        $this->assertNotNull($first);
        $this->disk()->assertExists($first);

        $this->post(route('employee.profile.avatar.update'), ['photo' => UploadedFile::fake()->image('b.png', 200, 200)]);
        $second = $user->fresh()->avatar_path;
        $this->assertNotSame($first, $second);
        $this->disk()->assertMissing($first);

        $this->get(route('avatar.show', $user))->assertOk();

        $this->delete(route('employee.profile.avatar.destroy'));
        $this->assertNull($user->fresh()->avatar_path);
        $this->disk()->assertMissing($second);
        $this->get(route('avatar.show', $user))->assertNotFound();
    }

    public function test_profile_photo_rejects_non_images_and_oversized_files(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user)
            ->post(route('employee.profile.avatar.update'), ['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('photo');

        $this->post(route('employee.profile.avatar.update'), ['photo' => UploadedFile::fake()->image('big.jpg')->size(3000)])
            ->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->avatar_path);
    }

    public function test_profile_photo_cannot_be_opened_without_login(): void
    {
        $user = $this->p['aldora'];
        $this->actingAs($user)->post(route('employee.profile.avatar.update'), ['photo' => UploadedFile::fake()->image('a.jpg')]);
        Auth::logout();

        $this->get(route('avatar.show', $user))->assertRedirect(route('login'));
    }
}