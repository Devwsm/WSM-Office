<?php

namespace Tests\Feature\It;

use App\Models\User;
use App\Support\Presence;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Monitor Login (Dashboard > IT) — pelacakan halaman terakhir, heartbeat, event
 * login/logout, status Online/Idle/Offline, dan akses halamannya.
 */
class LoginMonitorTest extends TestCase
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

    public function test_owner_and_it_viewers_can_open_the_login_monitor(): void
    {
        $this->actingAs($this->p['owner'])->get(route('dashboard.it.presence.index'))
            ->assertOk()->assertSee('Monitor Login');

        $this->grant($this->p['gepeng'], 'it', 'view');
        $this->actingAs($this->p['gepeng'])->get(route('dashboard.it.presence.index'))->assertOk();
    }

    public function test_employees_without_it_access_and_guests_are_rejected(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('dashboard.it.presence.index'))->assertForbidden();

        Auth::logout();
        $this->get(route('dashboard.it.presence.index'))->assertRedirect(route('login'));
    }

    public function test_opening_a_page_records_route_and_label_without_touching_updated_at(): void
    {
        $aldora = $this->p['aldora'];
        $updatedAt = $aldora->fresh()->updated_at->toDateTimeString();

        $this->actingAs($aldora)->get(route('employee.home'))->assertOk();

        $aldora->refresh();
        $this->assertSame('employee.home', $aldora->last_seen_route);
        $this->assertSame('App Mode · Home', $aldora->last_seen_label);
        $this->assertNotNull($aldora->last_seen_at);
        $this->assertSame($updatedAt, $aldora->updated_at->toDateTimeString());
    }

    public function test_dashboard_pages_use_friendly_labels(): void
    {
        $this->actingAs($this->p['owner'])->get(route('owner.dashboard'))->assertOk();

        $this->assertSame('Executive People Overview', $this->p['owner']->fresh()->last_seen_label);
    }

    public function test_ajax_photo_and_post_requests_do_not_count_as_page_views(): void
    {
        $aldora = $this->p['aldora'];

        $this->actingAs($aldora)->get(route('avatar.show', $aldora))->assertStatus(404);
        $this->actingAs($aldora)->get(route('employee.home'), ['X-Requested-With' => 'XMLHttpRequest']);

        $this->assertNull($aldora->fresh()->last_seen_at);
    }

    public function test_same_page_is_not_rewritten_within_20_seconds(): void
    {
        $aldora = $this->p['aldora'];
        $this->actingAs($aldora)->get(route('employee.home'));
        $first = $aldora->fresh()->last_seen_at;

        Carbon::setTestNow(Carbon::now()->addSeconds(10));
        $this->actingAs($aldora)->get(route('employee.home'));
        $this->assertTrue($first->equalTo($aldora->fresh()->last_seen_at));

        Carbon::setTestNow(Carbon::now()->addSeconds(30));
        $this->actingAs($aldora)->get(route('employee.home'));
        $this->assertTrue($aldora->fresh()->last_seen_at->greaterThan($first));
    }

    public function test_heartbeat_updates_the_time_but_keeps_the_last_page(): void
    {
        $aldora = $this->p['aldora'];
        $this->actingAs($aldora)->get(route('employee.leave.index'))->assertOk();
        $before = $aldora->fresh();

        Carbon::setTestNow(Carbon::now()->addMinutes(2));
        $this->actingAs($aldora)->post(route('presence.ping'))->assertNoContent();

        $after = $aldora->fresh();
        $this->assertTrue($after->last_seen_at->greaterThan($before->last_seen_at));
        $this->assertSame('employee.leave.index', $after->last_seen_route);
        $this->assertSame('App Mode · Izin / Cuti', $after->last_seen_label);
    }

    public function test_heartbeat_requires_login(): void
    {
        $this->post(route('presence.ping'))->assertRedirect(route('login'));
    }

    public function test_app_mode_and_dashboard_layouts_load_the_heartbeat_script(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('employee.home'))->assertSee('presence\\/ping', false);
        $this->actingAs($this->p['owner'])->get(route('owner.dashboard'))->assertSee('presence\\/ping', false);
    }

    public function test_online_idle_offline_status_follows_activity_age(): void
    {
        $u = $this->p['aldora'];

        $this->assertSame(Presence::OFFLINE, Presence::status($u), 'belum pernah tercatat');

        $u->forceFill(['last_seen_at' => now()->subSeconds(60)]);
        $this->assertSame(Presence::ONLINE, Presence::status($u));

        $u->forceFill(['last_seen_at' => now()->subMinutes(5)]);
        $this->assertSame(Presence::IDLE, Presence::status($u));

        $u->forceFill(['last_seen_at' => now()->subMinutes(20)]);
        $this->assertSame(Presence::OFFLINE, Presence::status($u));
    }

    public function test_login_and_logout_events_are_recorded_and_logout_goes_offline_immediately(): void
    {
        $u = $this->p['aldora'];

        event(new Login('web', $u, false));
        $u->refresh();
        $this->assertNotNull($u->last_login_at);
        $this->assertSame(Presence::ONLINE, Presence::status($u));

        Carbon::setTestNow(Carbon::now()->addSeconds(5));
        event(new Logout('web', $u));
        $u->refresh();
        $this->assertNotNull($u->last_logout_at);
        $this->assertSame(Presence::OFFLINE, Presence::status($u));

        Carbon::setTestNow(Carbon::now()->addSeconds(5));
        event(new Login('web', $u, false));
        $this->assertSame(Presence::ONLINE, Presence::status($u->fresh()));
    }

    public function test_page_shows_status_active_page_and_last_login(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('employee.workTracker.calendar'))->assertOk();
        event(new Login('web', $this->p['aldora']->fresh(), false));

        $html = $this->actingAs($this->p['owner'])->get(route('dashboard.it.presence.index'))
            ->assertOk()->getContent();

        $this->assertStringContainsString($this->p['aldora']->name, $html);
        $this->assertStringContainsString('Sedang di', $html);
        $this->assertStringContainsString('App Mode · Kalender Bersama', $html);
        $this->assertStringContainsString('Login terakhir', $html);
        $this->assertStringContainsString('Belum ada data aktivitas', $html); // karyawan lain belum pernah tercatat
    }

    public function test_my_work_tracker_page_is_recorded_with_its_own_label(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('employee.myWork.index'))->assertOk();

        $html = $this->actingAs($this->p['owner'])->get(route('dashboard.it.presence.index'))
            ->assertOk()->getContent();

        $this->assertStringContainsString('App Mode · My Work Tracker', $html);
        $this->assertStringNotContainsString('Halaman lain', $html);
    }

    public function test_status_filter_and_search(): void
    {
        $this->p['aldora']->forceFill(['last_seen_at' => now()->subSeconds(30)])->saveQuietly();
        $owner = $this->p['owner'];

        $online = $this->actingAs($owner)->get(route('dashboard.it.presence.index', ['status' => 'online']))
            ->assertOk()->getContent();
        $this->assertStringContainsString($this->p['aldora']->name, $online);
        $this->assertStringNotContainsString($this->p['gepeng']->name, $online);

        $search = $this->actingAs($owner)->get(route('dashboard.it.presence.index', ['q' => $this->p['gepeng']->name]))
            ->assertOk()->getContent();
        $this->assertStringContainsString($this->p['gepeng']->name, $search);
        $this->assertStringNotContainsString($this->p['aldora']->name, $search);
    }

    /** Ratakan spasi/baris baru supaya tes tidak pecah kalau editor merapikan (membungkus) teks di Blade. */
    private function squish(string $html): string
    {
        return preg_replace('/\s+/', ' ', $html);
    }

    public function test_accounts_with_a_temporary_password_are_flagged_and_filterable(): void
    {
        $this->p['aldora']->forceFill(['must_change_password' => true])->saveQuietly();
        $this->p['gepeng']->forceFill(['must_change_password' => false])->saveQuietly();
        $owner = $this->p['owner'];

        $all = $this->squish($this->actingAs($owner)->get(route('dashboard.it.presence.index'))->assertOk()->getContent());
        $this->assertStringContainsString('masih memakai password sementara', $all);
        $this->assertStringContainsString('Belum ganti password', $all);
        $this->assertStringContainsString($this->p['gepeng']->name, $all);

        $pending = $this->squish($this->actingAs($owner)->get(route('dashboard.it.presence.index', ['password' => 'pending']))
            ->assertOk()->getContent());
        $this->assertStringContainsString($this->p['aldora']->name, $pending);
        $this->assertStringNotContainsString($this->p['gepeng']->name, $pending);
    }

    public function test_temporary_password_warning_disappears_when_every_account_changed_it(): void
    {
        User::query()->update(['must_change_password' => false]);

        $html = $this->squish($this->actingAs($this->p['owner'])->get(route('dashboard.it.presence.index'))
            ->assertOk()->getContent());

        $this->assertStringNotContainsString('masih memakai password sementara', $html);
        $this->assertStringNotContainsString('Belum ganti password', $html);
    }

    public function test_ajax_requests_return_only_the_list_partial_without_layout(): void
    {
        $html = $this->actingAs($this->p['owner'])
            ->get(route('dashboard.it.presence.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->getContent();

        $this->assertStringNotContainsString('<html', $html);
        $this->assertStringContainsString('Online', $html);
        $this->assertStringContainsString('Diperbarui', $html);
    }

    public function test_login_monitor_link_is_in_the_sidebar_for_it_access_holders(): void
    {
        $this->actingAs($this->p['owner'])->get(route('dashboard.it.index'))
            ->assertOk()->assertSee(route('dashboard.it.presence.index'), false);
    }
}