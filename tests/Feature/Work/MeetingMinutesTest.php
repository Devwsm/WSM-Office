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
 * Rapat & Action Item (MoM): attendee, action item per-PIC, sinkron ke tracker, edit/hapus,
 * akses view-only, dan Blast menjadi memo.
 */
class MeetingMinutesTest extends TestCase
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

    private function meetingPayload(array $o = []): array
    {
        return array_merge([
            'date' => '2026-09-21',
            'time' => '10:00',
            'agenda' => 'Kickoff Project Q3',
            'notes' => 'Bahas timeline.',
            'decisions' => 'Rilis 30 Oktober.',
            'attendees' => [$this->p['manajer']->id, $this->p['gepeng']->id],
            'action_items' => [
                ['task' => 'Kirim brief', 'pic_employee_id' => $this->p['gepeng']->id, 'due_date' => '2026-09-23'],
                ['task' => 'Siapkan venue', 'pic_all' => '1', 'due_date' => '2026-09-25'],
            ],
        ], $o);
    }

    public function test_meeting_creation_saves_attendees_and_action_items_and_can_sync_to_tracker(): void
    {
        $project = $this->project();
        $aldora = $this->actingAs($this->p['aldora']);

        $aldora->get(route('dashboard.work.meetings.create'))->assertOk();
        $aldora->post(route('dashboard.work.meetings.store'), $this->meetingPayload(['project_id' => $project->id, 'sync_to_tracker' => '1']))
            ->assertRedirect(route('dashboard.work.meetings.index'))
            ->assertSessionHas('status', 'MoM berhasil ditambahkan.');

        $meeting = Meeting::sole();
        $this->assertSame('Kickoff Project Q3', $meeting->agenda);
        $this->assertSame($this->p['aldora']->id, $meeting->created_by);
        $this->assertCount(2, $meeting->attendees);
        $this->assertCount(2, $meeting->actionItems);

        $tasks = WorkItem::orderBy('id')->get();
        $this->assertCount(2, $tasks, 'Tiap action item harus jadi task di Work Tracker.');
        $this->assertSame($project->id, $tasks[0]->project_id);
        $this->assertSame($this->p['gepeng']->id, $tasks[0]->pic_employee_id);
        $this->assertSame('Pending', $tasks[0]->progress);
        $this->assertNotNull($tasks[0]->meeting_action_item_id);
        $this->assertSame('ALL TEAM', $tasks[1]->additional_pic);
        $this->assertNull($tasks[1]->pic_employee_id);
        $this->assertSame('From MoM: Kickoff Project Q3', $tasks[0]->notes);
    }

    public function test_meeting_without_sync_does_not_create_tracker_tasks(): void
    {
        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.meetings.store'), $this->meetingPayload())->assertRedirect();

        $this->assertDatabaseCount('meeting_action_items', 2);
        $this->assertDatabaseCount('work_items', 0);
    }

    public function test_meeting_validation(): void
    {
        $aldora = $this->actingAs($this->p['aldora']);
        $post = fn(array $o) => $aldora->post(route('dashboard.work.meetings.store'), $this->meetingPayload($o));

        $post(['agenda' => ''])->assertSessionHasErrors('agenda');
        $post(['date' => ''])->assertSessionHasErrors('date');
        $post(['time' => '10 pagi'])->assertSessionHasErrors('time');
        $post(['attendees' => [9999]])->assertSessionHasErrors('attendees.0');
        $post(['action_items' => [['task' => '']]])->assertSessionHasErrors('action_items.0.task');
        $post(['project_id' => 9999])->assertSessionHasErrors('project_id');

        $this->assertDatabaseCount('meetings', 0);
    }

    public function test_meeting_can_be_viewed_edited_and_action_items_removed_on_edit(): void
    {
        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.meetings.store'), $this->meetingPayload());
        $meeting = Meeting::sole();
        [$keep, $drop] = $meeting->actionItems()->orderBy('id')->get()->all();

        $this->get(route('dashboard.work.meetings.show', $meeting))->assertOk()->assertSee('Kickoff Project Q3')->assertSee('Kirim brief');
        $this->get(route('dashboard.work.meetings.edit', $meeting))->assertOk();

        $this->patch(route('dashboard.work.meetings.update', $meeting), $this->meetingPayload([
            'agenda' => 'Kickoff (revisi)',
            'attendees' => [$this->p['gepeng']->id],
            'action_items' => [
                ['id' => $keep->id, 'task' => 'Kirim brief FINAL', 'pic_employee_id' => $this->p['gepeng']->id],
                ['task' => 'Item baru', 'pic_employee_id' => $this->p['manajer']->id],
            ],
        ]))->assertRedirect(route('dashboard.work.meetings.index'))->assertSessionHas('status', 'MoM berhasil diperbarui.');

        $meeting->refresh();
        $this->assertSame('Kickoff (revisi)', $meeting->agenda);
        $this->assertCount(1, $meeting->attendees);
        $this->assertNull(\App\Models\MeetingActionItem::find($drop->id), 'Action item yang dihapus di form harus hilang.');
        $this->assertSame('Kirim brief FINAL', $keep->fresh()->task);
        $this->assertSame(['Kirim brief FINAL', 'Item baru'], $meeting->actionItems()->orderBy('id')->pluck('task')->all());
    }

    public function test_meeting_can_be_deleted(): void
    {
        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.meetings.store'), $this->meetingPayload());

        $this->delete(route('dashboard.work.meetings.destroy', Meeting::sole()))->assertSessionHas('status', 'MoM berhasil dihapus.');

        $this->assertDatabaseCount('meetings', 0);
    }

    public function test_view_only_user_can_read_meetings_but_not_change_them(): void
    {
        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.meetings.store'), $this->meetingPayload());
        $meeting = Meeting::sole();

        $g = $this->actingAs($this->p['gepeng']);
        $g->get(route('dashboard.work.meetings.index'))->assertOk()->assertSee('Kickoff Project Q3');
        $g->get(route('dashboard.work.meetings.show', $meeting))->assertOk();
        $g->get(route('dashboard.work.meetings.create'))->assertForbidden();
        $g->post(route('dashboard.work.meetings.store'), $this->meetingPayload())->assertForbidden();
        $g->get(route('dashboard.work.meetings.edit', $meeting))->assertForbidden();
        $g->patch(route('dashboard.work.meetings.update', $meeting), $this->meetingPayload())->assertForbidden();
        $g->delete(route('dashboard.work.meetings.destroy', $meeting))->assertForbidden();
        $g->post(route('dashboard.work.meetings.blast', $meeting))->assertForbidden();

        $this->assertDatabaseCount('meetings', 1);
    }

    public function test_blast_turns_the_minutes_into_a_memo_visible_on_every_employee_home(): void
    {
        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.meetings.store'), $this->meetingPayload());
        $meeting = Meeting::sole();

        $this->post(route('dashboard.work.meetings.blast', $meeting))
            ->assertRedirect(route('dashboard.work.meetings.index'))
            ->assertSessionHas('status', 'Ringkasan MoM berhasil di-blast jadi Memo ke semua karyawan.');

        $this->assertNotNull($meeting->fresh()->blasted_at);

        $memo = Memo::sole();
        $this->assertSame('mom', $memo->type);
        $this->assertSame('Kickoff Project Q3', $memo->title);
        $this->assertStringContainsString('Rilis 30 Oktober.', $memo->content);
        $this->assertStringContainsString('Kirim brief (PIC: Gepeng, Due: 23 Sep 2026)', $memo->content);
        $this->assertStringContainsString('ALL TEAM', $memo->content);

        foreach (['gepeng', 'hrd', 'manajer', 'owner'] as $who) {
            $this->actingAs($this->p[$who])->get(route('employee.home'))->assertOk()->assertSee('Kickoff Project Q3');
        }
    }

    public function test_blast_is_throttled_at_ten_per_minute(): void
    {
        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.meetings.store'), $this->meetingPayload());
        $meeting = Meeting::sole();

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('dashboard.work.meetings.blast', $meeting))->assertRedirect();
        }

        $this->post(route('dashboard.work.meetings.blast', $meeting))->assertStatus(429);
    }
}
