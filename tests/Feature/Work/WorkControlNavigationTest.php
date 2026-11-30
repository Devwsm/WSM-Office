<?php

namespace Tests\Feature\Work;

use App\Models\Meeting;
use App\Models\Memo;
use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Navigasi Work Control: urutan sidebar dan tab bar, tab bar bersama di semua halaman,
 * modal yang tidak berkedip saat load, pintu masuk modul, dan 403 untuk pengguna tanpa akses.
 */
class WorkControlNavigationTest extends TestCase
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
        $this->p = $this->company();
    }

    private function project(array $o = []): Project
    {
        return Project::create(array_merge([
            'name' => 'Album Q3',
            'priority' => 'High',
            'status' => 'On Development',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function item(array $o = []): WorkItem
    {
        return WorkItem::create(array_merge([
            'section' => 'General',
            'item_no' => 1,
            'title' => 'Approval lirik',
            'progress' => 'Pending',
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    public function test_work_control_sidebar_and_tabs_follow_prototype_order(): void
    {
        // Urutan prototype: Projects, Work Tracker, Timeline Calendar, MoM / Meeting, Memo Forum.
        $urls = [
            route('dashboard.work.projects.index'),
            route('dashboard.work.tracker.index'),
            route('dashboard.work.calendar'),
            route('dashboard.work.meetings.index'),
            route('dashboard.work.index'),
        ];
        $inOrder = function (string $html) use ($urls): void {
            $pos = array_map(fn($u) => strpos($html, 'href="' . $u . '"'), $urls);
            $this->assertNotContains(false, $pos, 'Semua menu Work Control harus ada.');
            $sorted = $pos;
            sort($sorted);
            $this->assertSame($sorted, $pos, 'Urutan menu Work Control harus sama dengan prototype.');
        };

        // Sidebar = kemunculan pertama tiap link di halaman (sidebar ada sebelum konten).
        $inOrder($this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))->getContent());
        // Tab bar (partial) berurutan sama.
        $inOrder(view('dashboard.work._tabs', ['active' => 'none'])->render());
    }

    public function test_every_work_control_page_has_the_shared_tab_bar(): void
    {
        $aldora = $this->actingAs($this->p['aldora']);

        foreach (['dashboard.work.projects.index', 'dashboard.work.tracker.index', 'dashboard.work.calendar', 'dashboard.work.meetings.index', 'dashboard.work.index'] as $route) {
            $aldora->get(route($route))->assertOk()->assertSee('aria-label="Work Control"', false);
        }
    }

    public function test_modals_stay_hidden_until_alpine_boots_so_they_do_not_flash_on_page_load(): void
    {
        // Tanpa aturan [x-cloak] global, overlay modal (fixed inset-0) tampil sebentar sebelum
        // Alpine siap lalu hilang: modal "berkedip" tiap Projects / Work Tracker dibuka.
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertMatchesRegularExpression('/\[x-cloak\]\s*\{[^}]*display:\s*none\s*!important/i', $css);

        $project = $this->project();
        $this->item(['project_id' => $project->id]);
        $aldora = $this->actingAs($this->p['aldora']);

        $aldora->get(route('dashboard.work.tracker.index'))->assertOk()->assertSee('x-show="taskModalOpen" x-cloak', false);
        $aldora->get(route('dashboard.work.projects.index'))->assertOk()->assertSee('x-show="open" x-cloak', false);
    }

    // Akses modul work

    public function test_users_without_work_access_get_403_everywhere_in_work_control(): void
    {
        foreach (['manajer', 'hrd'] as $who) {
            $u = $this->actingAs($this->p[$who]);

            $u->get(route('dashboard.work.index'))->assertForbidden();
            $u->get(route('dashboard.work.tracker.index'))->assertForbidden();
            $u->get(route('dashboard.work.meetings.index'))->assertForbidden();
            $u->get(route('dashboard.work.calendar'))->assertForbidden();
        }
    }

    public function test_work_module_card_on_the_dashboard_hub_opens_the_timeline_calendar(): void
    {
        $this->actingAs($this->p['gepeng'])->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('href="' . route('dashboard.work.calendar') . '"', false)
            ->assertDontSee('href="' . route('dashboard.work.index') . '" class="btn', false);

        $this->get(route('dashboard.work.calendar'))->assertOk();
    }

    public function test_work_control_sub_pages_link_back_to_the_calendar_not_to_the_memo_forum(): void
    {
        $back = '<a href="' . route('dashboard.work.calendar') . '" class="text-[11px] font-extrabold text-muted">';

        $this->actingAs($this->p['aldora']);

        foreach (['dashboard.work.projects.index', 'dashboard.work.tracker.index'] as $route) {
            $this->get(route($route))->assertOk()->assertSee($back, false);
        }

        $dashboardBack = '<a href="' . route('dashboard.index') . '" class="text-[11px] font-extrabold text-muted">';

        foreach (['dashboard.work.calendar', 'dashboard.work.meetings.index'] as $route) {
            $this->get(route($route))->assertOk()->assertSee($dashboardBack, false);
        }
    }
}
