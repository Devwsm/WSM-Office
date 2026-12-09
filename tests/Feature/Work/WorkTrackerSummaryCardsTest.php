<?php

namespace Tests\Feature\Work;

use App\Models\Project;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Kartu ringkasan Work Tracker (Hari Ini, Kelewat, Follow Up, Done) bisa diklik dan langsung
 * menyaring daftar task. Hari uji dibekukan Senin 2026-09-21. Gepeng = work `view`.
 */
class WorkTrackerSummaryCardsTest extends TestCase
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
        Storage::fake('local');
        $this->p = $this->company();
        $this->project = Project::create([
            'name' => 'Album Q4',
            'priority' => 'High',
            'status' => 'On Development',
            'created_by' => $this->p['owner']->id,
        ]);
    }

    private function item(string $title, string $due, string $progress = 'Pending', array $o = []): WorkItem
    {
        static $no = 0;

        return WorkItem::create(array_merge([
            'project_id' => $this->project->id,
            'section' => 'General',
            'item_no' => ++$no,
            'title' => $title,
            'due_date' => $due,
            'progress' => $progress,
            'priority' => 'Medium',
            'created_by' => $this->p['owner']->id,
        ], $o));
    }

    private function tracker(string $query = '')
    {
        return $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.tracker.index') . $query);
    }

    /** Jumlah baris task yang tampil di semua kartu project. */
    private function shownRows($response): int
    {
        return $response->viewData('cards')->sum('shown');
    }

    /** Cek teks halaman tanpa terpengaruh pemformat Blade (semua spasi/enter dianggap satu spasi). */
    private function seeSquashed($response, string $text, bool $expected = true): void
    {
        $html = preg_replace('/\s+/u', ' ', $response->getContent());

        $expected
            ? $this->assertStringContainsString($text, $html)
            : $this->assertStringNotContainsString($text, $html);
    }

    public function test_each_card_links_to_its_own_filter(): void
    {
        $this->item('Hari ini', '2026-09-21');
        $response = $this->tracker()->assertOk();

        $this->seeSquashed($response, 'href="' . route('dashboard.work.tracker.index', ['focus' => ['HARI INI']]) . '"');
        $this->seeSquashed($response, 'href="' . route('dashboard.work.tracker.index', ['focus' => ['KELEWAT']]) . '"');
        $this->seeSquashed($response, 'href="' . route('dashboard.work.tracker.index', ['progress' => ['Follow Up']]) . '"');
        $this->seeSquashed($response, 'href="' . route('dashboard.work.tracker.index', ['progress' => ['Done']]) . '"');
    }

    public function test_overdue_card_count_equals_the_rows_shown_after_clicking_it(): void
    {
        $this->item('Telat satu', '2026-09-10');
        $this->item('Telat dua', '2026-09-15', 'Follow Up');
        $this->item('Sudah selesai lama', '2026-09-01', 'Done');
        $this->item('Hari ini', '2026-09-21');
        // Focus yang diatur manual menang atas tanggal: yang tampil di kolom Focus = yang dihitung.
        $this->item('Focus manual', '2026-09-05', 'Pending', ['focus' => 'BESOK']);

        $response = $this->tracker()->assertOk();
        $overdue = $response->viewData('stats')['overdue'];

        $this->assertSame(2, $overdue);
        $clicked = $this->tracker('?focus[]=KELEWAT')->assertOk();
        $this->assertSame($overdue, $this->shownRows($clicked));
        $clicked->assertSee('Telat satu')->assertSee('Telat dua')
            ->assertDontSee('Sudah selesai lama')->assertDontSee('Focus manual')->assertDontSee('Hari ini');
    }

    public function test_today_follow_up_and_done_counts_match_their_filters(): void
    {
        $this->item('Hari ini 1', '2026-09-21');
        $this->item('Hari ini 2', '2026-09-21', 'On Development');
        $this->item('Follow up', '2026-09-30', 'Follow Up');
        $this->item('Selesai', '2026-09-30', 'Done');
        $stats = $this->tracker()->assertOk()->viewData('stats');

        $this->assertSame($stats['today'], $this->shownRows($this->tracker('?focus[]=HARI+INI')));
        $this->assertSame($stats['follow_up'], $this->shownRows($this->tracker('?progress[]=Follow+Up')));
        $this->assertSame($stats['done'], $this->shownRows($this->tracker('?progress[]=Done')));
        $this->assertSame([2, 1, 1], [$stats['today'], $stats['follow_up'], $stats['done']]);
    }

    public function test_active_card_is_marked_and_clicking_it_again_clears_the_filter(): void
    {
        $this->item('Telat', '2026-09-10');

        $response = $this->tracker('?focus[]=KELEWAT')->assertOk();

        // Kartu aktif menunjuk ke halaman tanpa filter; kartu lain tetap menyaring.
        $this->seeSquashed($response, 'href="' . route('dashboard.work.tracker.index') . '" aria-current="true"');
        $this->seeSquashed($response, 'ring-2 ring-ink');
        $this->seeSquashed($response, 'Klik untuk menampilkan semua lagi');

        // Tanpa filter: tidak ada kartu aktif.
        $this->seeSquashed($this->tracker()->assertOk(), 'aria-current="true"', false);
    }

    public function test_cards_keep_project_and_pic_filters_but_replace_progress_and_focus(): void
    {
        $this->item('Telat', '2026-09-10');
        $pic = $this->p['aldora']->id;

        $response = $this->tracker('?project_id[]=' . $this->project->id . '&pic[]=' . $pic . '&progress[]=Done&focus[]=AMAN')->assertOk();

        // Tanda & di alamat ditulis &amp; di HTML, jadi alamat dibandingkan dalam bentuk ter-escape.
        $this->seeSquashed($response, 'href="' . e(route('dashboard.work.tracker.index', [
            'project_id' => [$this->project->id],
            'pic' => [$pic],
            'focus' => ['HARI INI'],
        ])) . '"');
        // Filter progress/focus lama tidak ikut terbawa ke kartu lain.
        $this->seeSquashed($response, 'href="' . e(route('dashboard.work.tracker.index', [
            'project_id' => [$this->project->id],
            'pic' => [$pic],
            'progress' => ['Follow Up'],
        ])) . '"');
    }

    public function test_cards_work_the_same_for_manage_access(): void
    {
        $this->item('Telat', '2026-09-10');

        $this->actingAs($this->p['aldora'])->get(route('dashboard.work.tracker.index', ['focus' => ['KELEWAT']]))
            ->assertOk()->assertSee('Telat');
    }

    public function test_guests_are_still_sent_to_login(): void
    {
        $this->get(route('dashboard.work.tracker.index', ['focus' => ['KELEWAT']]))->assertRedirect(route('login'));
    }
}