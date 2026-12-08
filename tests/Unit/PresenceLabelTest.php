<?php

namespace Tests\Unit;

use App\Support\Presence;
use Tests\TestCase;

/**
 * Pemetaan nama route → label halaman untuk Monitor Login (config/presence.php).
 * Tidak menyentuh database.
 */
class PresenceLabelTest extends TestCase
{
    public function test_known_routes_get_their_friendly_label(): void
    {
        $this->assertSame('Pesan Kontak', Presence::labelFor('owner.contact-messages.index'));
        $this->assertSame('Pesan Kontak', Presence::labelFor('owner.contact-messages.destroy'));
    }

    public function test_app_mode_work_pages_have_their_own_labels(): void
    {
        $this->assertSame('App Mode · My Work Tracker', Presence::labelFor('employee.myWork.index'));
        $this->assertSame('App Mode · Kalender Bersama', Presence::labelFor('employee.workTracker.calendar'));
        // Halaman dashboard tetap berlabel sendiri, tidak tertukar dengan versi App Mode.
        $this->assertSame('Timeline Calendar', Presence::labelFor('dashboard.work.calendar'));
        $this->assertSame('Work Tracker', Presence::labelFor('dashboard.work.tracker.index'));
    }

    public function test_routes_that_are_not_page_views_are_ignored(): void
    {
        $this->assertNull(Presence::labelFor('presence.ping'));
        $this->assertNull(Presence::labelFor('logout'));
        $this->assertNull(Presence::labelFor(null));
    }

    public function test_unknown_routes_use_the_fallback_label(): void
    {
        $this->assertSame(
            config('presence.fallback_label', 'Halaman lain'),
            Presence::labelFor('route.yang.tidak.terdaftar'),
        );
    }
}