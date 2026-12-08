<?php

namespace Tests\Feature\Employee;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Halaman lengkap "My Work Tracker" (/app/my-work-tracker): Home hanya memuat 8 task teratas,
 * semua task milik sendiri ada di halaman ini (tab Aktif/Selesai, cari, filter status).
 * Hari uji dibekukan Senin 2026-09-21.
 */
class MyWorkTrackerPageTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private User $staff;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        // Karyawan tanpa akses dashboard apa pun.
        $this->staff = $this->makeUser('karyawan', [], $this->p['manajer']->id, ['name' => 'Legal Staff']);
        $this->project = Project::create([
            'name' => 'Album Q4',
            'priority' => 'High',
            'status' => 'On Development',
            'created_by' => $this->p['owner']->id,
        ]);
    }

    private function task(string $title, ?string $due, User $pic, array $o = []): WorkItem
    {
        static $no = 0;

        return WorkItem::create(array_merge([
            'project_id' => $this->project->id,
            'section' => 'CONTRACT',
            'item_no' => ++$no,
            'title' => $title,
            'due_date' => $due,
            'progress' => 'Pending',
            'priority' => 'Medium',
            'pic_employee_id' => $pic->id,
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    /**
     * Cek teks di halaman tanpa terpengaruh pemformat Blade yang memotong teks ke baris baru
     * atau menggeser spasi di dalam tag (semua spasi/enter dianggap satu spasi).
     */
    private function seeSquashed(\Illuminate\Testing\TestResponse $response, string $text, bool $expected = true): void
    {
        $html = preg_replace('/\s+/u', ' ', $response->getContent());

        $expected
            ? $this->assertStringContainsString($text, $html)
            : $this->assertStringNotContainsString($text, $html);
    }

    private function page(User $user, string $query = '')
    {
        return $this->actingAs($user)->get(route('employee.myWork.index') . $query);
    }

    public function test_home_shows_eight_tasks_and_links_to_the_full_page(): void
    {
        foreach (range(1, 12) as $i) {
            $this->task("Task lama {$i}", '2026-08-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), $this->staff);
        }

        $home = $this->actingAs($this->staff)->get(route('employee.home'))->assertOk();

        $this->seeSquashed($home, '12 open');
        $this->seeSquashed($home, 'Lihat semua task (4 lagi belum tampil)');
        $this->seeSquashed($home, route('employee.myWork.index'));
        $this->seeSquashed($home, '12 lewat deadline');
    }

    public function test_new_task_is_not_buried_under_old_overdue_tasks_on_home(): void
    {
        foreach (range(1, 10) as $i) {
            $this->task("Telat lama {$i}", '2026-07-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), $this->staff);
        }
        $this->task('Task baru dari Kanaya', '2026-09-25', $this->staff);

        $this->actingAs($this->staff)->get(route('employee.home'))
            ->assertOk()
            ->assertSee('Task baru dari Kanaya');
    }

    public function test_upcoming_tasks_come_before_undated_and_overdue_ones(): void
    {
        $this->task('Sudah telat', '2026-09-01', $this->staff);
        $this->task('Tanpa tanggal', null, $this->staff);
        $this->task('Hari ini', '2026-09-21', $this->staff);
        $this->task('Minggu depan', '2026-09-28', $this->staff);
        $this->task('Baru telat kemarin', '2026-09-20', $this->staff);

        $titles = $this->page($this->staff)->assertOk()->viewData('items')->pluck('title')->all();

        $this->assertSame(
            ['Hari ini', 'Minggu depan', 'Tanpa tanggal', 'Baru telat kemarin', 'Sudah telat'],
            $titles,
        );
    }

    public function test_full_page_lists_every_open_task_and_only_my_own(): void
    {
        foreach (range(1, 12) as $i) {
            $this->task("Task ke-{$i}", '2026-10-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), $this->staff);
        }
        $this->task('Milik orang lain', '2026-10-05', $this->p['aldora']);

        $response = $this->page($this->staff)->assertOk();

        $response->assertViewHas('items', fn($items) => $items->count() === 12);
        $response->assertSee('Task ke-12')->assertSee('Task ke-1')->assertDontSee('Milik orang lain');
    }

    public function test_additional_pic_sees_the_shared_task_too(): void
    {
        $shared = $this->task('Task bareng', '2026-09-30', $this->p['aldora']);
        $shared->additionalPics()->attach($this->staff->id);

        $this->page($this->staff)->assertOk()->assertSee('Task bareng');
    }

    public function test_done_tab_lists_finished_tasks_and_open_tab_hides_them(): void
    {
        $this->task('Masih jalan', '2026-09-30', $this->staff);
        $this->task('Sudah beres', '2026-09-10', $this->staff, ['progress' => 'Done']);

        $this->page($this->staff)->assertOk()->assertSee('Masih jalan')->assertDontSee('Sudah beres');
        $done = $this->page($this->staff, '?tab=selesai')->assertOk()
            ->assertSee('Sudah beres')->assertDontSee('Masih jalan');
        $this->seeSquashed($done, 'Salah tandai selesai?');
    }

    public function test_search_matches_title_note_project_and_section(): void
    {
        $this->task('Kontrak Rossa', '2026-09-30', $this->staff, ['notes' => 'tunggu tanda tangan']);
        $this->task('Poster rilis', '2026-09-30', $this->staff, ['section' => 'DESAIN']);

        $this->page($this->staff, '?q=rossa')->assertOk()->assertSee('Kontrak Rossa')->assertDontSee('Poster rilis');
        $this->page($this->staff, '?q=tanda+tangan')->assertOk()->assertSee('Kontrak Rossa')->assertDontSee('Poster rilis');
        $this->page($this->staff, '?q=desain')->assertOk()->assertSee('Poster rilis')->assertDontSee('Kontrak Rossa');
        $this->page($this->staff, '?q=album+q4')->assertOk()->assertSee('Kontrak Rossa')->assertSee('Poster rilis');
        $none = $this->page($this->staff, '?q=tidak-ada-yang-cocok')->assertOk();
        $this->seeSquashed($none, 'Tidak ada task yang cocok dengan pencarian atau filter ini.');
    }

    public function test_status_filter_accepts_several_statuses_and_ignores_unknown_ones(): void
    {
        $this->task('Lagi pending', '2026-09-30', $this->staff, ['progress' => 'Pending']);
        $this->task('Lagi follow up', '2026-09-30', $this->staff, ['progress' => 'Follow Up']);
        $this->task('Lagi dikerjakan', '2026-09-30', $this->staff, ['progress' => 'On Development']);

        $this->page($this->staff, '?status[]=Pending&status[]=Follow+Up')->assertOk()
            ->assertSee('Lagi pending')->assertSee('Lagi follow up')->assertDontSee('Lagi dikerjakan');

        // Status ngawur diabaikan: filter kosong = semua tampil.
        $this->page($this->staff, '?status[]=Ngawur')->assertOk()
            ->assertSee('Lagi pending')->assertSee('Lagi dikerjakan');

        // "Done" bukan pilihan filter di tab Aktif.
        $this->page($this->staff)->assertOk()
            ->assertViewHas('statusOptions', fn($o) => ! in_array('Done', $o, true) && count($o) === 5);
    }

    public function test_updating_from_the_full_page_returns_to_it_with_the_same_filters(): void
    {
        $item = $this->task('Kontrak Rossa', '2026-09-30', $this->staff);
        $back = '/app/my-work-tracker?q=rossa&status%5B0%5D=Pending';

        $this->actingAs($this->staff)
            ->patch(route('employee.workItems.progress', $item), ['progress' => 'Follow Up', 'return_to' => $back])
            ->assertRedirect($back);
        $this->actingAs($this->staff)
            ->patch(route('employee.workItems.note', $item), ['notes' => 'Sudah dikirim', 'return_to' => $back])
            ->assertRedirect($back);

        $fresh = $item->fresh();
        $this->assertSame('Follow Up', $fresh->progress);
        $this->assertSame('Sudah dikirim', $fresh->notes);
    }

    public function test_return_to_pointing_outside_the_app_is_ignored(): void
    {
        $item = $this->task('Kontrak Rossa', '2026-09-30', $this->staff);

        foreach (['//evil.example/phish', 'https://evil.example', '/\\evil.example', 'javascript:alert(1)'] as $bad) {
            $this->actingAs($this->staff)
                ->patch(route('employee.workItems.progress', $item), ['progress' => 'Follow Up', 'return_to' => $bad])
                ->assertRedirect(route('employee.home') . '#my-work-tracker');
        }
    }

    public function test_page_cards_carry_the_return_address_so_saving_comes_back_here(): void
    {
        $this->task('Kontrak Rossa', '2026-09-30', $this->staff);

        $this->seeSquashed(
            $this->page($this->staff, '?q=rossa')->assertOk(),
            'name="return_to" value="/app/my-work-tracker?q=rossa"',
        );
    }

    public function test_user_with_view_only_work_access_can_update_own_task_but_not_others(): void
    {
        $mine = $this->task('Task gepeng', '2026-09-30', $this->p['gepeng']);
        $other = $this->task('Task aldora', '2026-09-30', $this->p['aldora']);

        $this->actingAs($this->p['gepeng'])
            ->patch(route('employee.workItems.progress', $mine), ['progress' => 'Done'])->assertSessionHasNoErrors();
        $this->actingAs($this->p['gepeng'])
            ->patch(route('employee.workItems.note', $mine), ['notes' => 'Selesai'])->assertSessionHasNoErrors();
        $this->actingAs($this->p['gepeng'])
            ->patch(route('employee.workItems.progress', $other), ['progress' => 'Done'])->assertForbidden();

        $this->assertSame('Done', $mine->fresh()->progress);
        $this->assertSame('Selesai', $mine->fresh()->notes);
        $this->assertSame('Pending', $other->fresh()->progress);
    }

    // --- Isi halaman menurut akses dashboard Work -------------------------------------------

    public function test_view_only_access_can_switch_to_all_tasks_but_only_my_own_are_editable(): void
    {
        $this->task('Task gepeng', '2026-09-30', $this->p['gepeng']);
        $theirs = $this->task('Task aldora', '2026-09-30', $this->p['aldora']);

        // Bawaan: task sendiri saja.
        $mineOnly = $this->page($this->p['gepeng'])->assertOk()
            ->assertSee('Task gepeng')->assertDontSee('Task aldora');
        $this->seeSquashed($mineOnly, 'Semua task');

        // Semua task tim, hanya dibaca kecuali yang dia PIC-nya.
        $all = $this->page($this->p['gepeng'], '?scope=semua')->assertOk()
            ->assertSee('Task gepeng')->assertSee('Task aldora');
        $this->seeSquashed($all, 'PIC: Aldora');
        $this->seeSquashed($all, 'Seluruh task tim, hanya bisa dilihat');
        $this->seeSquashed($all, route('employee.workItems.progress', $theirs), false);
        $this->seeSquashed($all, route('employee.workItems.note', $theirs), false);
    }

    public function test_view_only_all_tasks_still_hides_locked_sections_and_can_be_searched_by_pic_name(): void
    {
        \App\Models\ProjectSection::ensure($this->project->id, 'RAHASIA');
        \App\Models\ProjectSection::query()->where('project_id', $this->project->id)->where('name', 'RAHASIA')
            ->firstOrFail()->viewers()->sync([$this->p['hrd']->id]);
        $this->task('Task terkunci', '2026-09-30', $this->p['aldora'], ['section' => 'RAHASIA']);
        $this->task('Task terbuka', '2026-09-30', $this->p['aldora']);

        $this->page($this->p['gepeng'], '?scope=semua')->assertOk()
            ->assertSee('Task terbuka')->assertDontSee('Task terkunci');
        $this->page($this->p['gepeng'], '?scope=semua&q=aldora')->assertOk()->assertSee('Task terbuka');
    }

    public function test_user_without_access_cannot_widen_the_list_with_the_scope_parameter(): void
    {
        $this->task('Task aldora', '2026-09-30', $this->p['aldora']);
        $this->task('Task legal', '2026-09-30', $this->staff);

        $response = $this->page($this->staff, '?scope=semua')->assertOk()
            ->assertSee('Task legal')->assertDontSee('Task aldora');
        $this->seeSquashed($response, 'Semua task', false);
    }

    public function test_manage_access_gets_a_button_to_work_control_and_keeps_its_own_list(): void
    {
        $this->task('Task aldora', '2026-09-30', $this->p['aldora']);
        $this->task('Task gepeng', '2026-09-30', $this->p['gepeng']);
        $button = route('dashboard.work.tracker.index');

        $manage = $this->page($this->p['aldora'])->assertOk()
            ->assertSee('Task aldora')->assertDontSee('Task gepeng');
        $this->seeSquashed($manage, 'Kelola semua task di Work Control');
        $this->seeSquashed($manage, $button);
        $this->seeSquashed($manage, 'Semua task', false);
        $this->seeSquashed($this->page($this->p['owner'])->assertOk(), 'Kelola semua task di Work Control');

        // Yang tidak berhak tidak melihat tombolnya.
        $this->page($this->p['gepeng'])->assertOk()->assertDontSee($button, false);
        $this->page($this->staff)->assertOk()->assertDontSee($button, false);
    }

    public function test_long_lists_are_split_into_pages(): void
    {
        foreach (range(1, 35) as $i) {
            $this->task('Task massal ' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), '2026-10-' . str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT), $this->staff);
        }

        $this->page($this->staff)->assertOk()
            ->assertViewHas('items', fn($items) => $items->count() === 30 && $items->total() === 35);
        $this->page($this->staff, '?page=2')->assertOk()
            ->assertViewHas('items', fn($items) => $items->count() === 5);
    }

    public function test_dashboard_work_control_pages_are_unchanged_for_view_only_access(): void
    {
        $this->task('Task gepeng', '2026-09-30', $this->p['gepeng']);
        $mine = WorkItem::query()->where('title', 'Task gepeng')->firstOrFail();

        // Work Control tetap seperti semula: tanpa form ubah status/catatan versi app mode.
        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()
            ->assertDontSee(route('employee.workItems.progress', $mine), false)
            ->assertDontSee(route('employee.workItems.note', $mine), false);
        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.calendar') . '?month=2026-09&status[]=Done')
            ->assertOk()
            ->assertDontSee('Terapkan');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('employee.myWork.index'))->assertRedirect(route('login'));
    }

    public function test_empty_states_are_friendly(): void
    {
        $this->seeSquashed($this->page($this->staff)->assertOk(), 'Tidak ada task aktif.');
        $this->seeSquashed($this->page($this->staff, '?tab=selesai')->assertOk(), 'Belum ada task yang selesai.');
    }
}