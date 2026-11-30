<?php

namespace Tests\Feature\Owner;

use App\Models\Project;
use App\Models\TeamGroup;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Kelompok Tim (dikelola Owner): CRUD, akses, penghapusan yang dijaga, dan dipakai sebagai
 * visibility project di kalender.
 */
class TeamGroupTest extends TestCase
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

    public function test_owner_creates_updates_and_deletes_team_groups(): void
    {
        $owner = $this->p['owner'];

        $this->actingAs($owner)->post(route('owner.team-groups.store'), [
            'name' => 'WS TEAM',
            'color' => '#dce8ff',
            'member_ids' => [$this->p['aldora']->id, $this->p['gepeng']->id],
        ])->assertSessionHasNoErrors();

        $group = TeamGroup::firstOrFail();
        $this->assertCount(2, $group->members);

        $this->patch(route('owner.team-groups.update', $group), ['name' => 'WS TEAM', 'color' => '#ddf0e4', 'member_ids' => [$this->p['aldora']->id]]);
        $this->assertCount(1, $group->fresh()->members);

        $this->post(route('owner.team-groups.store'), ['name' => 'WS TEAM', 'color' => '#dce8ff'])->assertSessionHasErrors('name');

        $this->delete(route('owner.team-groups.destroy', $group));
        $this->assertSame(0, TeamGroup::count());
    }

    public function test_regular_employee_cannot_open_team_groups(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('owner.team-groups.index'))->assertForbidden();
        $this->post(route('owner.team-groups.store'), ['name' => 'X', 'color' => '#dce8ff'])->assertForbidden();
    }

    public function test_group_still_used_by_a_project_cannot_be_deleted(): void
    {
        $group = TeamGroup::create(['name' => 'OPERATING', 'color' => '#ddf0e4']);
        Project::create(['slug' => 'p1', 'name' => 'P1', 'color' => '#3558f4', 'priority' => 'Medium', 'status' => 'On Development', 'visibility' => $group->visibilityKey(), 'created_by' => $this->p['owner']->id]);

        $this->actingAs($this->p['owner'])->delete(route('owner.team-groups.destroy', $group))->assertSessionHas('error');
        $this->assertSame(1, TeamGroup::count());
    }

    public function test_group_visibility_is_only_seen_by_its_members_on_the_calendar(): void
    {
        $group = TeamGroup::create(['name' => 'WS TEAM', 'color' => '#dce8ff']);
        $group->members()->sync([$this->p['aldora']->id]);

        $project = Project::create(['slug' => 'rahasia', 'name' => 'Proyek Kelompok', 'color' => '#3558f4', 'priority' => 'Medium', 'status' => 'On Development', 'visibility' => $group->visibilityKey(), 'created_by' => $this->p['owner']->id]);
        WorkItem::create(['project_id' => $project->id, 'section' => 'General', 'item_no' => 1, 'title' => 'Tugas Kelompok', 'due_date' => '2026-09-22', 'progress' => 'Pending', 'priority' => 'Medium', 'created_by' => $this->p['owner']->id]);

        $url = route('employee.workTracker.calendar') . '?month=2026-09';

        $this->actingAs($this->p['aldora'])->get($url)->assertSee('Tugas Kelompok');
        $this->actingAs($this->p['gepeng'])->get($url)->assertDontSee('Tugas Kelompok');
    }

    public function test_project_form_accepts_a_group_as_visibility(): void
    {
        $group = TeamGroup::create(['name' => 'WS TEAM', 'color' => '#dce8ff']);
        $options = Project::visibilityOptions();

        $this->assertSame('Kelompok · WS TEAM', $options['group:' . $group->id]);
        $this->assertArrayNotHasKey('group:9999', $options);
    }
}
