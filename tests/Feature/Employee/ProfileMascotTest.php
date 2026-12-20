<?php

namespace Tests\Feature\Employee;

use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Maskot attendance buatan sendiri, PER MOOD (kerja, makan, riset, deadline, pulang):
 * unggah, ganti, kembalikan satu mood / semua ke bawaan, validasi file, tampil di
 * Home/Profile, dan akses hanya untuk pemiliknya.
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

    private function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk;
    }

    /** HTML tanpa backslash: Js::from() menulis URL sebagai `http:\\/\\/...` di dalam atribut. */
    private function plain(string $html): string
    {
        return str_replace('\\', '', $html);
    }

    private function upload(string $mood, string $name = 'a.png', int $size = 300)
    {
        return $this->post(route('employee.profile.mascot.update', $mood), ['mascot' => UploadedFile::fake()->image($name, $size, $size)]);
    }

    public function test_employee_can_upload_replace_and_reset_one_mood(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user);
        $this->upload('kerja')->assertSessionHasNoErrors();

        $first = $user->fresh()->mascotPath('kerja');
        $this->assertNotNull($first);
        $this->disk()->assertExists($first);

        $this->upload('kerja', 'b.jpg');
        $second = $user->fresh()->mascotPath('kerja');
        $this->assertNotSame($first, $second);
        $this->disk()->assertMissing($first);

        $this->get(route('employee.profile.mascot.show', 'kerja'))->assertOk();

        $this->delete(route('employee.profile.mascot.destroy', 'kerja'))->assertRedirect();
        $this->assertNull($user->fresh()->mascotPath('kerja'));
        $this->assertFalse($user->fresh()->hasMascot());
        $this->disk()->assertMissing($second);
        $this->get(route('employee.profile.mascot.show', 'kerja'))->assertNotFound();
    }

    public function test_each_mood_keeps_its_own_image(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user);
        $this->upload('kerja');
        $this->upload('pulang', 'b.png');

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->mascotPath('kerja'));
        $this->assertNotNull($fresh->mascotPath('pulang'));
        $this->assertNotSame($fresh->mascotPath('kerja'), $fresh->mascotPath('pulang'));
        $this->assertNull($fresh->mascotPath('makan'));
        $this->assertTrue($fresh->hasMascot('kerja'));
        $this->assertFalse($fresh->hasMascot('makan'));

        $this->delete(route('employee.profile.mascot.destroy', 'kerja'));
        $fresh = $user->fresh();
        $this->assertNull($fresh->mascotPath('kerja'));
        $this->assertNotNull($fresh->mascotPath('pulang'));
    }

    public function test_reset_all_removes_every_custom_image(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user);
        $this->upload('kerja');
        $this->upload('riset', 'b.png');
        $paths = [$user->fresh()->mascotPath('kerja'), $user->fresh()->mascotPath('riset')];

        $this->delete(route('employee.profile.mascot.reset'))->assertRedirect();

        $this->assertNull($user->fresh()->mascot_paths);
        foreach ($paths as $path) {
            $this->disk()->assertMissing($path);
        }
    }

    public function test_a_file_shared_by_several_moods_is_only_deleted_with_the_last_one(): void
    {
        // Data hasil migrasi: satu file untuk kelima mood.
        $user = $this->p['aldora'];
        $path = 'mascots/legacy.png';
        $this->disk()->put($path, 'x');
        $user->update(['mascot_paths' => array_fill_keys(array_keys(User::MASCOT_MOODS), $path)]);

        $this->actingAs($user)->delete(route('employee.profile.mascot.destroy', 'kerja'));
        $this->disk()->assertExists($path);

        $this->upload('makan');
        $this->disk()->assertExists($path);

        $this->delete(route('employee.profile.mascot.reset'));
        $this->disk()->assertMissing($path);
    }

    public function test_unknown_mood_is_not_found(): void
    {
        $this->actingAs($this->p['aldora'])
            ->post(route('employee.profile.mascot.update', 'neon'), ['mascot' => UploadedFile::fake()->image('a.png', 300, 300)])
            ->assertNotFound();
    }

    public function test_mascot_rejects_non_images_oversized_and_tiny_files(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user)
            ->post(route('employee.profile.mascot.update', 'kerja'), ['mascot' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('mascot', null, 'mascot_kerja');

        $this->post(route('employee.profile.mascot.update', 'kerja'), ['mascot' => UploadedFile::fake()->image('big.jpg', 300, 300)->size(3000)])
            ->assertSessionHasErrors('mascot', null, 'mascot_kerja');

        $this->post(route('employee.profile.mascot.update', 'kerja'), ['mascot' => UploadedFile::fake()->image('tiny.png', 20, 20)])
            ->assertSessionHasErrors('mascot', null, 'mascot_kerja');

        $this->post(route('employee.profile.mascot.update', 'kerja'), [])->assertSessionHasErrors('mascot', null, 'mascot_kerja');

        $this->assertNull($user->fresh()->mascot_paths);
    }

    public function test_home_passes_each_mood_with_its_custom_url_to_the_mascot(): void
    {
        $user = $this->p['aldora'];

        $html = $this->actingAs($user)->get(route('employee.home'))->assertOk()->getContent();
        $this->assertStringContainsString('moodMascot', $html);
        $this->assertStringNotContainsString('profile/maskot', $this->plain($html));

        $this->upload('makan');

        $html = $this->actingAs($user->fresh())->get(route('employee.home'))->assertOk()->getContent();
        $this->assertStringContainsString('moodMascot', $html);
        $this->assertStringContainsString('profile/maskot/makan', $this->plain($html));
        $this->assertStringNotContainsString('profile/maskot/kerja', $this->plain($html));
    }

    public function test_profile_page_shows_a_card_for_every_mood(): void
    {
        $user = $this->p['aldora'];

        $html = $this->actingAs($user)->get(route('employee.profile.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Maskot Attendance', $html);
        foreach (User::MASCOT_MOODS as $key => $mood) {
            $this->assertStringContainsString(e($mood['label']), $html);
            $this->assertStringContainsString(route('employee.profile.mascot.update', $key), $html);
        }
        $this->assertSame(5, substr_count($html, '<article class="app-mood-tile'));
        $this->assertStringNotContainsString('Kembalikan semua ke bawaan', $html);

        $this->upload('riset');

        $html = $this->actingAs($user->fresh())->get(route('employee.profile.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Kembalikan semua ke bawaan', $html);
        // Tombol "kembalikan ke bawaan" hanya ada di mood yang punya gambar sendiri.
        $this->assertStringContainsString('id="mascot-reset-riset"', $html);
        $this->assertStringNotContainsString('id="mascot-reset-kerja"', $html);
    }

    public function test_profile_marks_the_mood_that_is_showing_right_now(): void
    {
        $this->assertSame('kerja', User::mascotMoodAt(Carbon::parse('2026-12-14 08:00', 'Asia/Jakarta')));
        $this->assertSame('makan', User::mascotMoodAt(Carbon::parse('2026-12-14 12:30', 'Asia/Jakarta')));
        $this->assertSame('riset', User::mascotMoodAt(Carbon::parse('2026-12-14 14:00', 'Asia/Jakarta')));
        $this->assertSame('deadline', User::mascotMoodAt(Carbon::parse('2026-12-14 16:59', 'Asia/Jakarta')));
        $this->assertSame('pulang', User::mascotMoodAt(Carbon::parse('2026-12-14 17:00', 'Asia/Jakarta')));
        $this->assertSame('pulang', User::mascotMoodAt(Carbon::parse('2026-12-14 21:00', 'Asia/Jakarta')));

        $html = $this->actingAs($this->p['aldora'])->get(route('employee.profile.index'))->getContent();
        $this->assertSame(1, substr_count($html, 'app-mood-now'));
    }

    public function test_each_user_only_sees_their_own_mascot(): void
    {
        $this->actingAs($this->p['aldora']);
        $this->upload('kerja');

        $this->actingAs($this->p['gepeng'])->get(route('employee.profile.mascot.show', 'kerja'))->assertNotFound();
    }

    public function test_mascot_cannot_be_opened_without_login(): void
    {
        $this->actingAs($this->p['aldora']);
        $this->upload('kerja');
        Auth::logout();

        $this->get(route('employee.profile.mascot.show', 'kerja'))->assertRedirect(route('login'));
    }
}