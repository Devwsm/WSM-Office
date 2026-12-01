<?php

namespace Tests\Feature\Employee;

use App\Models\Memo;
use App\Models\MemoRead;
use App\Models\MemoThreadMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Memo dan Inbox di App Mode: audiens memo, tanda sudah dibaca, balasan (dengan pembatasan
 * frekuensi), toggle sembunyikan, serta akses memo terarget/nonaktif.
 */
class MemoInboxTest extends TestCase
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

    private function memo(array $o = []): Memo
    {
        return Memo::create(array_merge([
            'type' => 'memo',
            'title' => 'Pengumuman',
            'content' => 'Isi pengumuman',
            'audience' => 'semua',
            'active' => true,
            'pinned' => false,
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    public function test_inactive_and_foreign_targeted_memos_are_hidden_from_home_and_inbox(): void
    {
        $this->memo(['title' => 'Memo Aktif Publik']);
        $this->memo(['title' => 'Memo Sudah Dimatikan', 'active' => false]);
        $private = $this->memo(['title' => 'Memo Khusus Gepeng', 'audience' => 'tertentu']);
        $private->recipients()->sync([$this->p['gepeng']->id]);

        // Home DAN modal Inbox (layouts.employee) sama-sama dirender di respons ini.
        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))
            ->assertSee('Memo Aktif Publik')->assertSee('Memo Khusus Gepeng')->assertDontSee('Memo Sudah Dimatikan');

        $rania = $this->actingAs($this->p['hrd'])->get(route('employee.home'));
        $rania->assertSee('Memo Aktif Publik')->assertDontSee('Memo Khusus Gepeng')->assertDontSee('Memo Sudah Dimatikan');
    }

    public function test_opening_home_marks_visible_memos_as_read_afterwards(): void
    {
        $memo = $this->memo();

        $this->assertFalse($memo->fresh()->isReadBy($this->p['gepeng']));

        $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertOk();

        $this->assertTrue($memo->fresh()->isReadBy($this->p['gepeng']));
        $this->assertFalse($memo->fresh()->isReadBy($this->p['aldora']), 'Status baca bersifat per-user.');
    }

    public function test_inbox_mark_all_read_endpoint_clears_the_unread_badge(): void
    {
        $this->memo(['title' => 'Satu']);
        $this->memo(['title' => 'Dua']);
        $hidden = $this->memo(['title' => 'Disembunyikan']);
        $this->actingAs($this->p['gepeng'])->post(route('employee.memo.toggleHidden', $hidden));

        $this->post(route('employee.memo.markAllRead'))->assertNoContent();

        $this->assertSame(2, MemoRead::where('user_id', $this->p['gepeng']->id)->whereNotNull('read_at')->count());
        $this->assertSame(0, Memo::query()->active()->visibleTo($this->p['gepeng'])->get()->reject(fn($m) => $m->isHiddenBy($this->p['gepeng']) || $m->isReadBy($this->p['gepeng']))->count());
    }

    public function test_memo_read_and_hidden_toggles_work_per_user(): void
    {
        $memo = $this->memo(['title' => 'Judul Unik Toggle']);
        $gepeng = $this->actingAs($this->p['gepeng']);

        $gepeng->post(route('employee.memo.toggleRead', $memo))->assertRedirect();
        $this->assertTrue($memo->fresh()->isReadBy($this->p['gepeng']));
        $gepeng->post(route('employee.memo.toggleRead', $memo));
        $this->assertFalse($memo->fresh()->isReadBy($this->p['gepeng']));

        $gepeng->post(route('employee.memo.toggleHidden', $memo))->assertSessionHas('status', 'Memo disembunyikan.');
        $this->assertTrue($memo->fresh()->isHiddenBy($this->p['gepeng']));
        // Home menaruh memo tersembunyi di bagian lipat "N disembunyikan"; di Inbox (modal) memo itu hilang.
        $gepeng->get(route('employee.home'))->assertSee('1 disembunyikan');

        $gepeng->post(route('employee.memo.toggleHidden', $memo))->assertSessionHas('status', 'Memo ditampilkan lagi.');
        $gepeng->get(route('employee.home'))->assertDontSee('disembunyikan');
        $this->assertFalse($memo->fresh()->isHiddenBy($this->p['gepeng']));

        $this->assertFalse($memo->fresh()->isHiddenBy($this->p['aldora']));
    }

    public function test_reply_is_saved_marks_the_memo_read_and_validates_input(): void
    {
        $memo = $this->memo();
        $gepeng = $this->actingAs($this->p['gepeng']);

        $gepeng->post(route('employee.memo.reply', $memo), ['message' => ''])->assertSessionHasErrors('message');
        $gepeng->post(route('employee.memo.reply', $memo), ['message' => str_repeat('x', 2001)])->assertSessionHasErrors('message');
        $this->assertSame(0, MemoThreadMessage::count());

        $gepeng->post(route('employee.memo.reply', $memo), ['message' => 'Siap, dikerjakan!'])
            ->assertSessionHas('status', 'Reply terkirim.');

        $this->assertSame('Siap, dikerjakan!', MemoThreadMessage::sole()->message);
        $this->assertSame($this->p['gepeng']->id, MemoThreadMessage::sole()->user_id);
        $this->assertTrue($memo->fresh()->isReadBy($this->p['gepeng']));
    }

    public function test_reply_is_throttled_at_fifteen_per_minute(): void
    {
        $memo = $this->memo();
        $gepeng = $this->actingAs($this->p['gepeng']);

        for ($i = 0; $i < 15; $i++) {
            $gepeng->post(route('employee.memo.reply', $memo), ['message' => "balasan {$i}"])->assertRedirect();
        }

        $gepeng->post(route('employee.memo.reply', $memo), ['message' => 'terlalu banyak'])->assertStatus(429);
        $this->assertSame(15, MemoThreadMessage::count());
    }

    /**
     * Dulu endpoint interaksi memo tidak memeriksa audiens: siapa pun yang
     * login bisa membalas atau menandai memo bertarget milik orang lain bila
     * menebak id-nya. Kini hanya audiens memo (dan memo harus aktif).
     */
    public function test_user_outside_the_audience_cannot_touch_a_targeted_memo(): void
    {
        $private = $this->memo(['audience' => 'tertentu']);
        $private->recipients()->sync([$this->p['gepeng']->id]);

        // Orang luar: semua interaksi ditolak dan tidak meninggalkan jejak.
        $rania = $this->actingAs($this->p['hrd']);
        $rania->post(route('employee.memo.reply', $private), ['message' => 'nyelonong'])->assertForbidden();
        $rania->post(route('employee.memo.toggleRead', $private))->assertForbidden();
        $rania->post(route('employee.memo.toggleHidden', $private))->assertForbidden();

        $this->assertSame(0, MemoThreadMessage::count());
        $this->assertSame(0, MemoRead::count());

        // Penerima terpilih boleh.
        $gepeng = $this->actingAs($this->p['gepeng']);
        $gepeng->post(route('employee.memo.reply', $private), ['message' => 'Siap'])->assertRedirect()->assertSessionHas('status');
        $gepeng->post(route('employee.memo.toggleRead', $private))->assertRedirect();
        $gepeng->post(route('employee.memo.toggleHidden', $private))->assertRedirect();
        $this->assertSame(1, MemoThreadMessage::count());

        // Pembuat memo (Owner) juga boleh, walau tidak ada di daftar penerima.
        $this->actingAs($this->p['owner'])->post(route('employee.memo.reply', $private), ['message' => 'Terima kasih'])
            ->assertRedirect()->assertSessionHas('status');
    }

    public function test_memo_for_everyone_stays_open_to_everyone_but_an_inactive_memo_is_closed(): void
    {
        $open = $this->memo(['title' => 'Untuk semua']);
        $closed = $this->memo(['title' => 'Sudah ditutup', 'active' => false]);

        foreach (['hrd', 'aldora', 'gepeng'] as $who) {
            $this->actingAs($this->p[$who])->post(route('employee.memo.reply', $open), ['message' => "dari {$who}"])
                ->assertRedirect()->assertSessionHas('status');
        }

        $this->actingAs($this->p['gepeng'])->post(route('employee.memo.reply', $closed), ['message' => 'terlambat'])->assertForbidden();
        $this->post(route('employee.memo.toggleHidden', $closed))->assertForbidden();

        $this->assertSame(3, MemoThreadMessage::count());
    }

    public function test_announcements_on_home_are_collapsible_cards_with_the_thread_inside(): void
    {
        $memo = $this->memo(['title' => 'Libur Akhir Tahun', 'content' => 'Kantor libur 31 Desember.', 'pinned' => true]);
        $memo->threadMessages()->create(['user_id' => $this->p['owner']->id, 'message' => 'Mohon konfirmasi ya']);
        $this->memo(['title' => 'Info Parkir', 'content' => 'Parkir pindah ke basement.']);

        $html = $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertOk()->getContent();

        // Satu kartu per pengumuman, header-nya tombol dropdown.
        $this->assertSame(2, substr_count($html, 'aria-controls="memo-body-'));
        $this->assertStringContainsString('x-data="{ open: false }"', $html);
        $this->assertStringContainsString(':aria-expanded="open', $html);

        // Isi, balasan, dan form balas ada di bagian dropdown kartunya.
        $this->assertStringContainsString('id="memo-body-' . $memo->id . '"', $html);
        $this->assertStringContainsString('Mohon konfirmasi ya', $html);
        $this->assertStringContainsString('action="' . route('employee.memo.reply', $memo) . '"', $html);
        $this->assertStringContainsString('action="' . route('employee.memo.toggleHidden', $memo) . '"', $html);
    }

    public function test_announcement_card_shows_the_reply_count_and_unread_dot(): void
    {
        $memo = $this->memo(['title' => 'Rapat Besok']);
        $memo->threadMessages()->create(['user_id' => $this->p['owner']->id, 'message' => 'Satu']);
        $memo->threadMessages()->create(['user_id' => $this->p['hrd']->id, 'message' => 'Dua']);

        $html = $this->actingAs($this->p['gepeng'])->get(route('employee.home'))->assertOk()->getContent();

        $this->assertStringContainsString('title="Belum dibaca"', $html);
        $this->assertMatchesRegularExpression('/<\/svg>\s*2\s*<\/span>/', $html);
    }
}