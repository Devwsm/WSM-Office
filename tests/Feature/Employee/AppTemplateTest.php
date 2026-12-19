<?php

namespace Tests\Feature\Employee;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Template tampilan App Mode (Candy Bento = bawaan, Klasik WSM = lama),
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

    public function test_default_template_is_candy_bento_without_inline_colors(): void
    {
        $user = $this->user();

        $html = $this->actingAs($user)->get(route('employee.home'))->assertOk()->getContent();

        $this->assertSame('candy', $user->appTemplate());
        $this->assertStringContainsString('app-mode tpl-candy', $html);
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

    public function test_reset_returns_colors_to_the_template_defaults_but_keeps_the_template(): void
    {
        $user = $this->user(['theme_colors' => ['template' => 'klasik', 'background' => '#112233']]);

        $this->actingAs($user)->delete(route('employee.profile.theme.reset'))->assertRedirect();

        $fresh = $user->fresh();
        $this->assertSame('klasik', $fresh->appTemplate());
        $this->assertSame(User::THEME_PRESETS['klasik'], $fresh->themeColors());
    }

    public function test_every_role_lands_on_app_mode_home_after_login(): void
    {
        foreach (['owner', 'manajer', 'karyawan'] as $role) {
            $user = $this->user(['role' => $role, 'password' => bcrypt('password')]);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect(route('employee.home'));
            auth()->logout();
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

    private function colors(string $template): array
    {
        return ['template' => $template] + User::THEME_PRESETS[$template];
    }
}