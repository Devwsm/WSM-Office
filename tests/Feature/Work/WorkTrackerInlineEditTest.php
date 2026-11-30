<?php

namespace Tests\Feature\Work;

use App\Models\Project;
use App\Models\ProjectSection;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Edit satuan di Work Tracker: field inline, validasi, hak pengelola, dan PIC utama baru
 * dikeluarkan dari PIC tambahan.
 */
class WorkTrackerInlineEditTest extends TestCase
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

    public function test_manage_can_edit_single_fields_inline(): void
    {
        $item = $this->item();
        $a = $this->actingAs($this->p['aldora']);

        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'title', 'value' => 'Judul baru'])->assertOk();
        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'due_date', 'value' => '2026-10-10'])->assertOk();
        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'pic_employee_id', 'value' => (string) $this->p['gepeng']->id])->assertOk();
        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'link', 'value' => 'https://example.com/x'])->assertOk();

        $item->refresh();
        $this->assertSame('Judul baru', $item->title);
        $this->assertSame('2026-10-10', $item->due_date->toDateString());
        $this->assertSame($this->p['gepeng']->id, $item->pic_employee_id);
        $this->assertSame('https://example.com/x', $item->link);
        $this->assertSame('Pending', $item->progress); // kolom lain tidak tersentuh
    }

    public function test_inline_edit_validates_and_is_manage_only(): void
    {
        $item = $this->item();

        $this->actingAs($this->p['gepeng'])
            ->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'title', 'value' => 'Nakal'])
            ->assertForbidden();

        $a = $this->actingAs($this->p['aldora']);
        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'title', 'value' => '   '])->assertStatus(422);
        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'link', 'value' => 'bukan-url'])->assertStatus(422);
        $a->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'progress', 'value' => 'Done'])->assertStatus(422);

        $this->assertSame('Item uji', $item->fresh()->title);
        $this->assertSame('Pending', $item->fresh()->progress);
    }

    public function test_new_main_pic_is_removed_from_additional_pics(): void
    {
        $item = $this->item(['pic_employee_id' => $this->p['aldora']->id]);
        $item->additionalPics()->sync([$this->p['gepeng']->id]);

        $this->actingAs($this->p['aldora'])
            ->patchJson(route('dashboard.work.tracker.items.field', $item), ['field' => 'pic_employee_id', 'value' => (string) $this->p['gepeng']->id])
            ->assertOk();

        $this->assertSame([], $item->additionalPics()->pluck('users.id')->all());
    }
}
