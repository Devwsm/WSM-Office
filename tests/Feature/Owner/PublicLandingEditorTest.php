<?php

namespace Tests\Feature\Owner;

use App\Models\OfficeSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Editor beranda publik oleh Owner/Developer: teks bawaan, validasi, reset, dan pembatasan akses.
 */
class PublicLandingEditorTest extends TestCase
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

    public function test_public_home_uses_default_text_until_the_owner_changes_it(): void
    {
        $this->get(route('public.home'))
            ->assertSee('Musik, karya, dan tim di baliknya.')
            ->assertSee('Terbuka');

        $this->actingAs($this->p['owner'])->patch(route('owner.landing.update'), [
            'headline' => 'Judul Baru Beranda',
            'tagline' => 'Tagline baru dari Owner.',
            'cards' => [
                ['label' => 'A', 'title' => 'Satu', 'color' => '#111111'],
                ['label' => 'B', 'title' => 'Dua', 'color' => '#ffffff'],
                ['label' => 'C', 'title' => 'Tiga', 'color' => '#3558f4'],
                ['label' => 'D', 'title' => 'Empat', 'color' => '#b4ef4b'],
            ],
        ])->assertSessionHasNoErrors();

        Auth::logout();

        $this->get(route('public.home'))
            ->assertSee('Judul Baru Beranda')
            ->assertSee('Tagline baru dari Owner.')
            ->assertSee('Empat')
            ->assertDontSee('Musik, karya, dan tim di baliknya.');

        $landing = OfficeSetting::current()->landing();
        $this->assertSame('#ffffff', $landing['cards'][0]['text']);
        $this->assertSame('#13220d', $landing['cards'][1]['text']);
    }

    public function test_home_editor_rejects_invalid_input_and_reset_restores_defaults(): void
    {
        $owner = $this->p['owner'];

        $this->actingAs($owner)->patch(route('owner.landing.update'), [
            'headline' => '',
            'tagline' => 'x',
            'cards' => [['label' => 'A', 'title' => 'B', 'color' => 'bukanwarna']],
        ])->assertSessionHasErrors(['headline', 'cards', 'cards.0.color']);

        OfficeSetting::query()->first()->update(['landing_content' => ['headline' => 'Custom']]);
        $this->assertTrue(OfficeSetting::current()->landing()['customized']);

        $this->delete(route('owner.landing.reset'));
        $this->assertFalse(OfficeSetting::current()->landing()['customized']);
        $this->assertSame('Musik, karya, dan tim di baliknya.', OfficeSetting::current()->landing()['headline']);
    }

    public function test_only_owner_or_developer_can_change_the_home_page(): void
    {
        $this->actingAs($this->p['aldora'])->patch(route('owner.landing.update'), [])->assertForbidden();
        $this->delete(route('owner.landing.reset'))->assertForbidden();
    }
}