<?php

namespace Tests\Feature\Employee;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Template tampilan App Mode (Klasik WSM = bawaan, Candy Bento = pilihan),
 * login selalu ke App Mode, dan kalender mini cuti di Home.
 */
class AppTemplateTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
    }

    private function user(array $attrs = []): User
    {
        return User::factory()->create(['role' => 'karyawan', 'join_date' => '2025-01-06'] + $attrs);
    }

    public function test_default_template_is_klasik_wsm_without_inline_colors(): void
    {
        $user = $this->user();

        $html = $this->actingAs($user)->get(route('employee.home'))->assertOk()->getContent();

        $this->assertSame('klasik', $user->appTemplate());
        $this->assertStringContainsString('app-mode tpl-klasik', $html);
        $this->assertStringNotContainsString('--color-cream:', $html);
    }

    public function test_user_can_choose_the_klasik_template_and_it_needs_no_inline_colors(): void
    {
        $user = $this->user();

        $this->actingAs($user)->patch(route('employee.profile.theme.update'), $this->colors('klasik'))
            ->assertRedirect();

        $this->assertSame('klasik', $user->fresh()->appTemplate());
        $this->assertFalse($user->fresh()->hasCustomTheme());

        $html = $this->actingAs($user->fresh())->get(route('employee.home'))->getContent();
        $this->assertStringContainsString('app-mode tpl-klasik', $html);
        $this->assertStringNotContainsString('--color-cream:', $html);
    }

    public function test_unknown_template_is_rejected(): void
    {
        $user = $this->user();

        $this->actingAs($user)->patch(route('employee.profile.theme.update'), ['template' => 'neon'] + $this->colors('candy'))
            ->assertSessionHasErrors('template');
        $this->assertNull($user->fresh()->theme_colors);
    }

    public function test_reset_always_returns_to_the_klasik_wsm_template(): void
    {
        $user = $this->user(['theme_colors' => ['template' => 'midnight', 'background' => '#112233']]);

        $this->actingAs($user)->delete(route('employee.profile.theme.reset'))->assertRedirect();

        $fresh = $user->fresh();
        $this->assertSame('klasik', $fresh->appTemplate());
        $this->assertSame(User::THEME_PRESETS['klasik'], $fresh->themeColors());
        $this->assertNull($fresh->theme_colors);
    }

    public function test_popups_are_teleported_to_body_so_they_cover_the_whole_screen(): void
    {
        $user = $this->user();

        foreach (['employee.home', 'employee.profile.index'] as $route) {
            $html = $this->actingAs($user)->get(route($route))->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/<template x-teleport="body">\s*<div x-show=/', $html);
        }
    }

    public function test_every_role_lands_on_app_mode_home_after_login(): void
    {
        foreach (['owner', 'manajer', 'karyawan'] as $role) {
            $user = $this->user(['role' => $role, 'password' => bcrypt('password')]);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route('employee.home'));
            Auth::logout();
        }
    }

    public function test_home_shows_the_mini_leave_calendar_with_leave_days(): void
    {
        $user = $this->user();
        $start = now()->addDays(2)->toDateString();
        LeaveRequest::create([
            'user_id' => $user->id,
            'type' => 'cuti_tahunan',
            'start_date' => $start,
            'end_date' => $start,
            'work_days' => 1,
            'reason' => 'Tes',
            'status' => 'disetujui',
        ]);

        $html = $this->actingAs($user)->get(route('employee.home'))->assertOk()->getContent();

        $this->assertStringContainsString('leaveMiniCal', $html);
        $this->assertStringContainsString('Leave Calendar', $html);
        $this->assertStringContainsString($start, $html);
    }

    public function test_dark_templates_are_available_and_add_the_dark_class_without_inline_colors(): void
    {
        foreach (['midnight', 'espresso'] as $template) {
            $user = $this->user();

            $this->actingAs($user)->patch(route('employee.profile.theme.update'), $this->colors($template))
                ->assertRedirect();

            $fresh = $user->fresh();
            $this->assertSame($template, $fresh->appTemplate());
            $this->assertTrue($fresh->isDarkTemplate());
            $this->assertFalse($fresh->hasCustomTheme());

            $html = $this->actingAs($fresh)->get(route('employee.home'))->getContent();
            $this->assertStringContainsString("app-mode tpl-{$template} tpl-dark", $html);
            $this->assertStringNotContainsString('--color-cream:', $html);
        }
    }

    public function test_light_templates_do_not_get_the_dark_class(): void
    {
        $user = $this->user();

        $html = $this->actingAs($user)->get(route('employee.home'))->getContent();

        $this->assertFalse($user->isDarkTemplate());
        $this->assertStringNotContainsString('tpl-dark', $html);
    }

    public function test_candy_bento_has_its_own_palette_matching_the_stylesheet(): void
    {
        $candy = User::THEME_PRESETS['candy'];
        $this->assertNotSame(User::THEME_PRESETS['klasik'], $candy);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\.app-mode\.tpl-candy \{[^}]*' . $candy['background'] . '/', $css);
    }

    public function test_every_template_preset_has_all_seven_colors_and_dark_ones_use_light_text(): void
    {
        foreach (array_keys(User::TEMPLATES) as $template) {
            $this->assertSame(array_keys(User::THEME_DEFAULTS), array_keys(User::THEME_PRESETS[$template]), $template);
        }

        foreach (['midnight', 'espresso'] as $template) {
            $preset = User::THEME_PRESETS[$template];
            $this->assertSame($preset['primary'], $preset['text'], $template);
            $this->assertSame('#0d1020', User::onInkColor($preset['primary']), $template);
        }
    }

    public function test_text_color_on_primary_follows_the_primary_brightness(): void
    {
        $this->assertSame('#ffffff', User::onInkColor('#172b4d'));
        $this->assertSame('#ffffff', User::onInkColor('#101010'));
        $this->assertSame('#0d1020', User::onInkColor('#f2efe7'));
        $this->assertSame('#ffffff', User::onInkColor('bukan-warna'));

        $user = $this->user(['theme_colors' => ['template' => 'midnight', 'background' => '#101830']]);
        $html = $this->actingAs($user)->get(route('employee.home'))->getContent();

        $this->assertStringContainsString('--color-cream:#101830', $html);
        $this->assertStringContainsString('--color-on-ink:#0d1020', $html);
    }

    public function test_profile_lists_four_templates_and_its_color_form_is_driven_by_a_js_component(): void
    {
        $user = $this->user();

        $html = $this->actingAs($user)->get(route('employee.profile.index'))->assertOk()->getContent();

        foreach (['Candy Bento', 'Klasik WSM', 'Midnight Bento', 'Espresso Dark'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        // Regresi: x-data inline pernah terpotong oleh tanda kutip di komentar sehingga
        // kolom warna kosong dan template tidak bisa diklik.
        $this->assertStringContainsString('personalColors(', $html);
        $this->assertStringNotContainsString('this.apply(); },', $html);
        $this->assertStringContainsString("pick('midnight')", $html);
    }

    private function colors(string $template): array
    {
        return ['template' => $template] + User::THEME_PRESETS[$template];
    }
}