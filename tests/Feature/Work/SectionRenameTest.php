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
 * Ganti nama section: item mengikuti, validasi (duplikat/kosong/terlalu panjang), dan hak
 * akses (view-only dan section terkunci ditolak).
 */
class SectionRenameTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private Project $a;

    private Project $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->p = $this->company();
        $this->a = $this->project('Alpha');
        $this->b = $this->project('Beta');
    }

    private function project(string $name, array $o = []): Project
    {
        return Project::create(array_merge([
            'name' => $name,
            'priority' => 'High',
            'status' => 'On Development',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function item(Project $project, string $section, string $title, array $o = []): WorkItem
    {
        return WorkItem::create(array_merge([
            'project_id' => $project->id,
            'section' => $section,
            'item_no' => 1,
            'title' => $title,
            'progress' => 'Pending',
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function section(Project $project, string $name): ProjectSection
    {
        return ProjectSection::where('project_id', $project->id)->where('name', $name)->firstOrFail();
    }

    public function test_section_can_be_renamed_and_items_follow(): void
    {
        $this->item($this->a, 'CONTRACT', 'Isi kontrak');
        $this->item($this->b, 'CONTRACT', 'Kontrak Beta');
        $section = $this->section($this->a, 'CONTRACT');

        $this->actingAs($this->p['aldora'])
            ->patchJson(route('dashboard.work.tracker.sections.update', $section), ['name' => '  Legal   Docs '])
            ->assertOk()->assertJson(['ok' => true, 'name' => 'Legal Docs']);

        $this->assertSame('Legal Docs', $section->fresh()->name);
        $this->assertSame('Legal Docs', WorkItem::where('title', 'Isi kontrak')->value('section'));
        // Project lain dengan nama section yang sama tidak ikut berubah.
        $this->assertSame('CONTRACT', WorkItem::where('title', 'Kontrak Beta')->value('section'));
        $this->assertSame(1, ProjectSection::where('project_id', $this->a->id)->count());
        $this->assertTrue(AuditLog::where('action', 'Section diganti nama')->exists());
    }

    public function test_rename_rejects_duplicates_blank_and_too_long_but_allows_case_change(): void
    {
        $this->item($this->a, 'SONG', 'Lagu');
        $this->item($this->a, 'AUDIO', 'Mixing', ['item_no' => 2]);
        $song = $this->section($this->a, 'SONG');
        $as = $this->actingAs($this->p['aldora']);

        $as->patchJson(route('dashboard.work.tracker.sections.update', $song), ['name' => 'audio'])->assertStatus(422);
        $as->patchJson(route('dashboard.work.tracker.sections.update', $song), ['name' => '   '])->assertStatus(422);
        $as->patchJson(route('dashboard.work.tracker.sections.update', $song), ['name' => str_repeat('x', 81)])->assertStatus(422);
        $as->patchJson(route('dashboard.work.tracker.sections.update', $song), [])->assertStatus(422);
        $this->assertSame('SONG', $song->fresh()->name);

        $as->patchJson(route('dashboard.work.tracker.sections.update', $song), ['name' => 'Song'])->assertOk();
        $this->assertSame('Song', $song->fresh()->name);
        $this->assertSame('Song', WorkItem::where('title', 'Lagu')->value('section'));
    }

    public function test_rename_is_denied_for_view_only_and_for_locked_sections(): void
    {
        $this->item($this->a, 'SONG', 'Lagu');
        $song = $this->section($this->a, 'SONG');

        $this->actingAs($this->p['gepeng'])
            ->patchJson(route('dashboard.work.tracker.sections.update', $song), ['name' => 'X'])->assertForbidden();

        $song->viewers()->sync([$this->p['hrd']->id]);
        $this->actingAs($this->p['aldora'])
            ->patchJson(route('dashboard.work.tracker.sections.update', $song), ['name' => 'X'])->assertForbidden();
        $this->assertSame('SONG', $song->fresh()->name);
    }

    public function test_rename_button_only_for_managers_and_title_is_a_textarea(): void
    {
        $item = $this->item($this->a, 'SONG', 'Judul panjang yang bisa melebar');

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()->assertSee('wtStartRename(event, ', false)->assertSee('wt-title-input', false)
            ->assertSee("wtSaveField({$item->id}, 'title', this)", false);

        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.tracker.index'))
            ->assertOk()->assertDontSee('wtStartRename(event, ', false)->assertSee('Judul panjang yang bisa melebar');
    }
}
