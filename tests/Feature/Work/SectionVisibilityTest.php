<?php

namespace Tests\Feature\Work;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectSection;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Visibility section per orang: hanya Owner/Developer yang mengatur, PIC otomatis menjadi
 * viewer, section terkunci bagi yang bukan viewer, dan endpoint tulis menolak pengelola tanpa akses.
 */
class SectionVisibilityTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        $this->project = Project::create(['name' => 'Album Q4', 'priority' => 'High', 'status' => 'On Development', 'created_by' => $this->p['owner']->id]);
    }

    private function item(array $o = []): WorkItem
    {
        return WorkItem::create(array_merge([
            'project_id' => $this->project->id,
            'section' => 'CONTRACT',
            'item_no' => 1,
            'title' => 'Item uji',
            'due_date' => '2026-09-24',
            'progress' => 'Pending',
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function section(string $name = 'CONTRACT'): ProjectSection
    {
        ProjectSection::ensure($this->project->id, $name);

        return ProjectSection::query()->where('project_id', $this->project->id)->where('name', $name)->firstOrFail();
    }

    public function test_owner_can_set_and_clear_section_viewers_and_it_is_audited(): void
    {
        $section = $this->section();
        $a = $this->actingAs($this->p['owner']);

        $a->put(route('dashboard.work.tracker.sections.viewers', $section), ['user_ids' => [$this->p['hrd']->id]])->assertRedirect();
        $this->assertSame([$this->p['hrd']->id], $section->viewers()->pluck('users.id')->all());
        $this->assertTrue(AuditLog::query()->where('action', 'Visibility section diubah')->exists());

        $a->put(route('dashboard.work.tracker.sections.viewers', $section), [])->assertRedirect();
        $this->assertSame([], $section->viewers()->pluck('users.id')->all());
    }

    public function test_developer_can_set_section_viewers(): void
    {
        $section = $this->section();
        $dev = $this->makeDeveloper($this->p['owner']);

        $this->actingAs($dev)
            ->put(route('dashboard.work.tracker.sections.viewers', $section), ['user_ids' => [$this->p['gepeng']->id]])
            ->assertRedirect();
        $this->assertSame([$this->p['gepeng']->id], $section->viewers()->pluck('users.id')->all());
    }

    public function test_work_manage_who_is_not_owner_or_developer_cannot_set_section_viewers(): void
    {
        $section = $this->section();
        $section->viewers()->sync([$this->p['hrd']->id]);

        // Aldora punya work=manage (boleh kelola task/section), tapi bukan Owner/Developer.
        $this->actingAs($this->p['aldora'])
            ->put(route('dashboard.work.tracker.sections.viewers', $section), ['user_ids' => [$this->p['aldora']->id]])
            ->assertForbidden();
        $this->actingAs($this->p['aldora'])
            ->put(route('dashboard.work.tracker.sections.viewers', $section), [])
            ->assertForbidden();

        // Tidak ada yang berubah dan tidak ada jejak audit perubahan.
        $this->assertSame([$this->p['hrd']->id], $section->viewers()->pluck('users.id')->all());
        $this->assertFalse(AuditLog::query()->where('action', 'Visibility section diubah')->exists());
    }

    public function test_visibility_button_is_only_shown_to_owner_and_developer(): void
    {
        $this->item(['title' => 'Item pemicu section']);
        $dev = $this->makeDeveloper($this->p['owner']);

        foreach ([$this->p['owner'], $dev] as $user) {
            $this->actingAs($user)->get(route('dashboard.work.tracker.index'))
                ->assertOk()->assertSee('Atur siapa yang bisa melihat section ini')->assertSee('Siapa yang bisa lihat?');
        }

        // work=manage biasa tetap bisa mengelola section (warna/urutan), tapi tidak melihat kontrol visibility.
        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()->assertSee('Ubah warna section')
            ->assertDontSee('Atur siapa yang bisa melihat section ini')->assertDontSee('Siapa yang bisa lihat?');
    }

    public function test_view_only_user_cannot_change_section_viewers(): void
    {
        $this->actingAs($this->p['gepeng'])
            ->put(route('dashboard.work.tracker.sections.viewers', $this->section()), ['user_ids' => [$this->p['gepeng']->id]])
            ->assertForbidden();
    }

    public function test_restricted_section_is_locked_for_non_viewers_but_open_to_owner_developer_viewer_and_pic(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia kontrak']);
        $this->item(['title' => 'Tugas pribadi Gepeng', 'item_no' => 2, 'pic_employee_id' => $this->p['gepeng']->id]);
        $this->item(['title' => 'Terbuka', 'section' => 'OPEN', 'item_no' => 1]);
        $dev = $this->makeDeveloper($this->p['owner']);
        $noAccess = 'Tidak ada akses ke item di dalam section ini';

        // Akses Manage saja TIDAK cukup: section tampil terkunci, isinya (judul item) tidak ikut terkirim.
        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()->assertSee($noAccess)->assertSee('wt-locked', false)->assertSee('Terkunci')->assertSee('Terbuka')
            ->assertDontSee('Rahasia kontrak')->assertDontSee('Tugas pribadi Gepeng');

        // PIC item di section itu otomatis viewer: membuka SELURUH section, bukan cuma task miliknya.
        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()->assertSee('Rahasia kontrak')->assertSee('Tugas pribadi Gepeng')->assertDontSee('wt-locked', false);

        // Owner dan Developer selalu bisa membuka (pengecualian), walau tidak dipilih sebagai viewer.
        foreach ([$this->p['owner'], $dev] as $user) {
            $this->actingAs($user)->get(route('dashboard.work.tracker.index'))
                ->assertOk()->assertSee('Rahasia kontrak')->assertDontSee('wt-locked', false);
        }
        $this->actingAs($this->p['owner'])->get(route('dashboard.work.tracker.index'))->assertSee('1 orang');
    }

    public function test_additional_pic_also_counts_as_automatic_viewer(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia kontrak'])->additionalPics()->sync([$this->p['aldora']->id]);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()->assertSee('Rahasia kontrak')->assertDontSee('wt-locked', false);
    }

    public function test_locked_section_is_not_offered_in_add_task_form_and_hidden_when_filtering(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Rahasia kontrak']);
        $this->item(['title' => 'Terbuka', 'section' => 'OPEN', 'item_no' => 1]);

        $html = $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))->assertOk()->getContent();
        // Daftar section untuk form Tambah Task (JSON per project) tidak memuat section terkunci.
        $this->assertStringContainsString('const wtSections = {"' . $this->project->id . '":["OPEN"]}', $html);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index', ['progress' => 'Pending']))
            ->assertOk()->assertDontSee('Terkunci');
    }

    public function test_write_endpoints_reject_work_manage_users_without_access_to_a_locked_section(): void
    {
        $section = $this->section();
        $section->viewers()->sync([$this->p['hrd']->id]);
        $item = $this->item(['title' => 'Rahasia kontrak']);
        $a = $this->actingAs($this->p['aldora']);
        $payload = ['project_id' => $this->project->id, 'section' => 'CONTRACT', 'title' => 'Diubah', 'progress' => 'Done', 'priority' => 'High'];

        $a->patchJson(route('dashboard.work.tracker.items.progress', $item), ['progress' => 'Done'])->assertForbidden();
        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'title', 'value' => 'Diubah'])->assertForbidden();
        $a->patchJson(route('dashboard.work.tracker.items.note', $item), ['notes' => 'diubah'])->assertForbidden();
        $a->patch(route('dashboard.work.tracker.items.update', $item), $payload)->assertForbidden();
        $a->post(route('dashboard.work.tracker.items.store'), $payload)->assertForbidden();
        $a->delete(route('dashboard.work.tracker.items.destroy', $item))->assertForbidden();
        $a->patch(route('dashboard.work.tracker.sections.update', $section), ['color' => '#112233'])->assertForbidden();
        $a->patch(route('dashboard.work.tracker.sections.move', $section), ['direction' => 'down'])->assertForbidden();
        $a->delete(route('dashboard.work.tracker.sections.destroy', $section), ['confirm_name' => 'CONTRACT'])->assertForbidden();
        $a->delete(route('dashboard.work.tracker.projects.destroy', $this->project))->assertForbidden();
        $a->patchJson(route('dashboard.work.calendar.items.move', $item), ['due_date' => '2026-10-30'])->assertForbidden();

        // Memindahkan item SENDIRI ke section terkunci juga ditolak.
        $own = $this->item(['title' => 'Item terbuka', 'section' => 'OPEN', 'item_no' => 5, 'pic_employee_id' => $this->p['aldora']->id]);
        $a->patch(route('dashboard.work.tracker.items.update', $own), array_merge($payload, ['title' => 'Item terbuka']))->assertForbidden();

        $item->refresh();
        $this->assertSame('Rahasia kontrak', $item->title);
        $this->assertSame('Pending', $item->progress);
        $this->assertSame('2026-09-24', $item->due_date->toDateString());
        $this->assertNull($item->notes);
        $this->assertSame('OPEN', $own->fresh()->section);
        $this->assertSame(2, WorkItem::query()->where('project_id', $this->project->id)->count());
        $this->assertNotNull($this->project->fresh());
        $this->assertTrue(ProjectSection::query()->whereKey($section->id)->exists());
    }

    public function test_owner_developer_and_viewers_can_still_change_a_locked_section(): void
    {
        $section = $this->section();
        $section->viewers()->sync([$this->p['aldora']->id]);
        $item = $this->item(['title' => 'Rahasia kontrak']);
        $dev = $this->makeDeveloper($this->p['owner']);

        $this->actingAs($this->p['owner'])->patchJson(route('dashboard.work.tracker.items.progress', $item), ['progress' => 'Done'])->assertOk();
        $this->actingAs($dev)->patchJson(route('dashboard.work.tracker.items.note', $item), ['notes' => 'dari developer'])->assertOk();
        $this->actingAs($this->p['aldora'])->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'title', 'value' => 'Judul viewer'])->assertOk();

        $item->refresh();
        $this->assertSame('Done', $item->progress);
        $this->assertSame('dari developer', $item->notes);
        $this->assertSame('Judul viewer', $item->title);
    }

    public function test_pic_is_added_to_viewers_automatically_when_owner_restricts_a_section(): void
    {
        $section = $this->section();
        $this->item(['title' => 'Tugas Gepeng', 'pic_employee_id' => $this->p['gepeng']->id]);
        $this->item(['title' => 'Tugas bersama', 'item_no' => 2])->additionalPics()->sync([$this->p['aldora']->id]);

        // Checkbox PIC disabled di UI (tidak terkirim); server tetap memasukkan semua PIC.
        $this->actingAs($this->p['owner'])
            ->put(route('dashboard.work.tracker.sections.viewers', $section), ['access' => 'selected', 'user_ids' => [$this->p['hrd']->id]])
            ->assertRedirect();
        $ids = $section->viewers()->pluck('users.id')->all();
        sort($ids);
        $expected = [$this->p['hrd']->id, $this->p['gepeng']->id, $this->p['aldora']->id];
        sort($expected);
        $this->assertSame($expected, $ids);

        // Pilihan "Terbuka untuk semua orang" mengosongkan daftar walau ada PIC.
        $this->actingAs($this->p['owner'])
            ->put(route('dashboard.work.tracker.sections.viewers', $section), ['access' => 'all'])
            ->assertRedirect();
        $this->assertSame([], $section->viewers()->pluck('users.id')->all());
    }

    public function test_restricting_with_nobody_selected_and_no_pic_is_rejected_instead_of_silently_opening(): void
    {
        $section = $this->section();
        $section->viewers()->sync([$this->p['hrd']->id]);

        $this->actingAs($this->p['owner'])
            ->put(route('dashboard.work.tracker.sections.viewers', $section), ['access' => 'selected'])
            ->assertSessionHasErrors('user_ids');
        $this->assertSame([$this->p['hrd']->id], $section->viewers()->pluck('users.id')->all());
    }

    public function test_visibility_modal_marks_pic_users_for_the_owner(): void
    {
        $this->section()->viewers()->sync([$this->p['hrd']->id]);
        $this->item(['title' => 'Tugas Gepeng', 'pic_employee_id' => $this->p['gepeng']->id]);

        $html = $this->actingAs($this->p['owner'])->get(route('dashboard.work.tracker.index'))->assertOk()->getContent();
        $this->assertStringContainsString('viewersModal.pics.includes(' . $this->p['gepeng']->id . ')', $html);
        $this->assertStringContainsString('Terbuka untuk semua orang', $html);
        $this->assertStringContainsString('Hanya orang tertentu', $html);
        // Payload section: PIC Gepeng terdaftar sebagai PIC, mode awal "selected" karena sudah dibatasi.
        $q = '(?:\\\\u0022|&quot;|")';
        $this->assertMatchesRegularExpression('/pics' . $q . ':\[' . $this->p['gepeng']->id . '\]/', $html);
        $this->assertMatchesRegularExpression('/access' . $q . ':' . $q . 'selected/', $html);
    }
}
