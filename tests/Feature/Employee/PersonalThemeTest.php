<?php

namespace Tests\Feature\Employee;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Warna tampilan pribadi: tersimpan dan dipakai di layout hanya untuk pemiliknya, validasi
 * hex, dan reset ke bawaan.
 */
class PersonalThemeTest extends TestCase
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

    public function test_personal_colors_are_saved_and_applied_only_to_their_owner(): void
    {
        $a = $this->p['aldora'];
        $b = $this->p['gepeng'];

        $this->actingAs($a)->patch(route('employee.profile.theme.update'), [
            'background' => '#112233',
            'text' => '#ffffff',
            'primary' => '#aa0000',
            'success' => '#00aa00',
            'attention' => '#aaaa00',
            'danger' => '#aa00aa',
            'leave' => '#00aaaa',
        ])->assertSessionHasNoErrors();

        $this->assertSame('#112233', $a->fresh()->themeColors()['background']);

        $this->get(route('employee.profile.index'))->assertSee('--color-cream:#112233', false);
        $this->actingAs($b)->get(route('employee.profile.index'))->assertDontSee('--color-cream:#112233', false);
    }

    public function test_personal_colors_reject_non_hex_values_and_reset_restores_defaults(): void
    {
        $user = $this->p['aldora'];

        $this->actingAs($user)->patch(route('employee.profile.theme.update'), [
            'background' => 'red;background:url(x)',
            'text' => '#111111',
            'primary' => '#111111',
            'success' => '#27c84d',
            'attention' => '#deb92e',
            'danger' => '#f16c61',
            'leave' => '#b4ef4b',
        ])->assertSessionHasErrors('background');
        $this->assertNull($user->fresh()->theme_colors);

        $user->update(['theme_colors' => ['background' => '#112233']]);
        $this->assertTrue($user->fresh()->hasCustomTheme());

        $this->delete(route('employee.profile.theme.reset'));
        $this->assertFalse($user->fresh()->hasCustomTheme());
        $this->assertSame(User::THEME_DEFAULTS, $user->fresh()->themeColors());
    }

    public function test_layout_adds_no_style_when_no_theme_is_saved(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('employee.profile.index'))->assertDontSee('--color-cream:', false);
    }
}
