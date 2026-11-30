<?php

namespace Tests\Feature\Work;

use App\Models\Memo;
use App\Models\MemoThreadMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Memo Forum (Work Control): hak lihat vs kelola, validasi, memo terarget, pin, edit/nonaktifkan/hapus,
 * dan balasan manajemen–karyawan.
 */
class MemoForumTest extends TestCase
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

    private function memoPayload(array $o = []): array
    {
        return array_merge([
            'type' => 'memo',
            'title' => 'Libur bersama',
            'content' => 'Kantor libur Jumat depan.',
            'audience' => 'semua',
        ], $o);
    }

    public function test_memo_forum_is_visible_to_view_and_manage_but_write_actions_need_manage(): void
    {
        $memo = Memo::create($this->memoPayload() + ['created_by' => $this->p['owner']->id]);

        $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.index'))->assertOk()->assertSee('Libur bersama');

        $gepeng = $this->actingAs($this->p['gepeng']);
        $gepeng->get(route('dashboard.work.create'))->assertForbidden();
        $gepeng->post(route('dashboard.work.store'), $this->memoPayload())->assertForbidden();
        $gepeng->get(route('dashboard.work.edit', $memo))->assertForbidden();
        $gepeng->patch(route('dashboard.work.update', $memo), $this->memoPayload())->assertForbidden();
        $gepeng->delete(route('dashboard.work.destroy', $memo))->assertForbidden();
        $gepeng->post(route('dashboard.work.toggleActive', $memo))->assertForbidden();
        $gepeng->post(route('dashboard.work.reply', $memo), ['message' => 'x'])->assertForbidden();

        $this->assertDatabaseCount('memos', 1);
    }

    public function test_memo_validation(): void
    {
        $aldora = $this->actingAs($this->p['aldora']);
        $post = fn(array $o) => $aldora->post(route('dashboard.work.store'), $this->memoPayload($o));

        $post(['title' => ''])->assertSessionHasErrors('title');
        $post(['content' => ''])->assertSessionHasErrors('content');
        $post(['type' => 'iklan'])->assertSessionHasErrors('type');
        $post(['audience' => 'siapa-saja'])->assertSessionHasErrors('audience');
        $post(['title' => str_repeat('x', 151)])->assertSessionHasErrors('title');
        $post(['audience' => 'tertentu'])->assertSessionHasErrors('recipients');
        $post(['audience' => 'tertentu', 'recipients' => [9999]])->assertSessionHasErrors('recipients.0');

        $this->assertDatabaseCount('memos', 0);
    }

    public function test_manager_of_work_module_creates_pinned_memo_for_everyone(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.create'))->assertOk();

        $this->post(route('dashboard.work.store'), $this->memoPayload(['pinned' => '1']))
            ->assertRedirect(route('dashboard.work.index'))
            ->assertSessionHas('status', 'Memo/MoM berhasil ditambahkan.');

        $memo = Memo::sole();
        $this->assertTrue($memo->pinned);
        $this->assertTrue($memo->active);
        $this->assertSame($this->p['aldora']->id, $memo->created_by);
        $this->assertSame('semua', $memo->audience);

        foreach (['gepeng', 'hrd', 'manajer'] as $who) {
            $this->actingAs($this->p[$who])->get(route('employee.home'))->assertOk()->assertSee('Libur bersama');
        }
    }

    public function test_targeted_memo_only_appears_for_selected_recipients_and_its_creator(): void
    {
        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.store'), $this->memoPayload([
            'title' => 'Rahasia Tim Kreatif',
            'audience' => 'tertentu',
            'recipients' => [$this->p['gepeng']->id],
        ]))->assertRedirect();

        $memo = Memo::sole();
        $this->assertSame([$this->p['gepeng']->id], $memo->recipients()->pluck('users.id')->all());

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertSee('Rahasia Tim Kreatif');
        $this->actingAs($this->p['aldora'])->get(route('employee.home'))->assertSee('Rahasia Tim Kreatif'); // pembuat
        $this->actingAs($this->p['hrd'])->get(route('employee.home'))->assertDontSee('Rahasia Tim Kreatif');
        $this->actingAs($this->p['manajer'])->get(route('employee.home'))->assertDontSee('Rahasia Tim Kreatif');
    }

    public function test_memo_edit_deactivate_reactivate_and_delete(): void
    {
        $memo = Memo::create($this->memoPayload() + ['created_by' => $this->p['owner']->id, 'active' => true]);
        $aldora = $this->actingAs($this->p['aldora']);

        $aldora->get(route('dashboard.work.edit', $memo))->assertOk();
        $aldora->patch(route('dashboard.work.update', $memo), $this->memoPayload(['title' => 'Judul Baru', 'pinned' => '1']))
            ->assertRedirect(route('dashboard.work.index'))
            ->assertSessionHas('status', 'Memo/MoM berhasil diperbarui.');
        $this->assertSame('Judul Baru', $memo->fresh()->title);
        $this->assertTrue($memo->fresh()->pinned);

        // Nonaktif → hilang dari Home karyawan, tetap ada di forum manajemen.
        $aldora->post(route('dashboard.work.toggleActive', $memo));
        $this->assertFalse($memo->fresh()->active);
        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertDontSee('Judul Baru');
        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.index'))->assertSee('Judul Baru');

        $aldora->post(route('dashboard.work.toggleActive', $memo));
        $this->assertTrue($memo->fresh()->active);
        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertSee('Judul Baru');

        $this->actingAs($this->p['aldora'])->delete(route('dashboard.work.destroy', $memo))
            ->assertSessionHas('status', 'Memo/MoM berhasil dihapus.');
        $this->assertDatabaseCount('memos', 0);
    }

    public function test_pinned_memos_come_first_on_the_employee_home(): void
    {
        Memo::create($this->memoPayload(['title' => 'Memo biasa terbaru']) + ['created_by' => $this->p['owner']->id, 'created_at' => now()]);
        Memo::create($this->memoPayload(['title' => 'Memo pinned lama']) + ['created_by' => $this->p['owner']->id, 'pinned' => true, 'created_at' => now()->subDays(5)]);

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))
            ->assertOk()
            ->assertViewHas('memos', fn($m) => $m->pluck('title')->all() === ['Memo pinned lama', 'Memo biasa terbaru']);
    }

    public function test_management_reply_is_shown_to_employees_and_marked_read_by_management(): void
    {
        $memo = Memo::create($this->memoPayload() + ['created_by' => $this->p['owner']->id]);

        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.reply', $memo), ['message' => 'Balasan dari manajemen'])
            ->assertSessionHas('status', 'Reply terkirim.');

        $reply = MemoThreadMessage::sole();
        $this->assertNotNull($reply->read_by_management_at);

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertSee('Balasan dari manajemen');

        $this->actingAs($this->p['aldora'])->post(route('dashboard.work.reply', $memo), ['message' => ''])->assertSessionHasErrors('message');
    }

    public function test_employee_reply_is_unread_for_management_until_the_forum_is_opened(): void
    {
        $memo = Memo::create($this->memoPayload() + ['created_by' => $this->p['owner']->id]);

        $this->actingAs($this->p['gepeng'])->post(route('employee.memo.reply', $memo), ['message' => 'Siap, noted!'])
            ->assertSessionHas('status', 'Reply terkirim.');

        $this->assertNull(MemoThreadMessage::sole()->read_by_management_at);

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.index'))->assertOk()->assertSee('Siap, noted!');

        $this->assertNotNull(MemoThreadMessage::sole()->read_by_management_at);
    }
}
