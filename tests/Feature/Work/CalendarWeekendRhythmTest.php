<?php

namespace Tests\Feature\Work;

use App\Models\OfficeSetting;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Ritme mingguan di header kalender, termasuk ritme event Sabtu/Minggu: bawaan dan penyimpanan.
 */
class CalendarWeekendRhythmTest extends TestCase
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

    public function test_weekend_event_rhythm_defaults_and_is_in_the_header(): void
    {
        $rhythm = OfficeSetting::current()->calendarRhythm();
        $this->assertSame([0, 1, 2, 3, 4, 5, 6], array_keys($rhythm));
        $this->assertSame('Event', $rhythm[6]['mode']);
        $this->assertSame('Event', $rhythm[0]['mode']);
        $this->assertSame([1, 2, 3, 4, 5], array_keys(OfficeSetting::current()->weeklyRhythm())); // App Mode tetap 5 hari kerja

        // Dashboard Owner (Executive People Overview) 7 hari, sama dengan header kalender.
        $ownerHtml = $this->actingAs($this->p['owner'])->get(route('owner.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('Event &amp; Show', $ownerHtml);
        $this->assertStringContainsString('Minggu', $ownerHtml);
        $this->assertStringContainsString('Sabtu', $ownerHtml);

        $html = $this->actingAs($this->p['gepeng'])->get(route('dashboard.work.calendar'))->assertOk()->getContent();
        $this->assertStringContainsString('Event &amp; Show', $html);
        // Ritme tidak lagi diulang di setiap tanggal: 1 kali di header, bukan ~42 kali.
        $this->assertLessThan(5, substr_count($html, 'Alignment &amp; Planning'));
    }

    public function test_weekend_rhythm_can_be_saved_and_keeps_weekday_values(): void
    {
        $rows = [];
        foreach (OfficeSetting::DEFAULT_WEEKLY_RHYTHM as $dow => $d) {
            $rows[$dow] = ['focus' => $d['focus'], 'mode' => $d['mode'], 'hours' => ''];
        }
        $rows[6] = ['focus' => 'Showcase Sabtu', 'mode' => 'Event', 'hours' => '19:00–23:00'];
        $rows[0] = ['focus' => 'Bongkar Panggung', 'mode' => 'Flexible', 'hours' => ''];

        $this->actingAs($this->p['aldora'])->patch(route('dashboard.work.calendar.rhythm.update'), ['rhythm' => $rows])->assertRedirect();

        $rhythm = OfficeSetting::current()->calendarRhythm();
        $this->assertSame('Showcase Sabtu', $rhythm[6]['focus']);
        $this->assertSame('19:00–23:00', $rhythm[6]['hours']);
        $this->assertSame('Bongkar Panggung', $rhythm[0]['focus']);
        $this->assertSame('Alignment & Planning', $rhythm[1]['focus']);
    }
}
