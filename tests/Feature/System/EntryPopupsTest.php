<?php

namespace Tests\Feature\System;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Popup informasi preview (config/entry_popups.php, App\Support\EntryPopups,
 * partials/entry-popups.blade.php).
 *
 * `phpunit.xml` mematikan WOS_ENTRY_POPUPS secara default — tiap tes di sini menyalakannya
 * sendiri lewat Config::set('entry_popups.enabled', true).
 *
 * Yang TIDAK dites di sini (manual): antrean tampil + sessionStorage
 * (resources/js/entry-popups.js), animasi equalizer/vinyl, tampilan di HP.
 */
class EntryPopupsTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('entry_popups.enabled', true);

        $this->officeSetting();
    }

    public function test_popup_shows_on_the_login_page_but_not_on_the_public_site(): void
    {
        // Situs publik murni informasi: tidak ada popup "uji coba".
        foreach (['public.home', 'public.about', 'public.services', 'public.careers', 'public.contact'] as $name) {
            $this->get(route($name))
                ->assertOk()
                ->assertDontSee('Masih tahap uji coba', false);
        }

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masih tahap uji coba', false);
    }

    public function test_app_mode_shows_welcome_then_warning_in_that_order(): void
    {
        $aldora = $this->company()['aldora'];

        $html = $this->actingAs($aldora)->get(route('employee.home'))->assertOk()->getContent();

        $this->assertStringContainsString('Welcome to W.O.S', $html);
        $this->assertStringContainsString('Masih tahap uji coba', $html);

        // Data popup dikirim sebagai JSON ke x-data (Illuminate\Support\Js::from,
        // tanda kutip di-encode jadi \u0022) — Sambutan harus ada SEBELUM
        // Peringatan di array `popups` (urutan tampil).
        $welcomePos = strpos($html, 'key\u0022:\u0022welcome\u0022');
        $noticePos = strpos($html, 'key\u0022:\u0022notice-app\u0022');

        $this->assertIsInt($welcomePos, 'Popup welcome tidak ditemukan di data x-data.');
        $this->assertIsInt($noticePos, 'Popup notice-app tidak ditemukan di data x-data.');
        $this->assertLessThan($noticePos, $welcomePos, 'Sambutan harus muncul lebih dulu daripada Peringatan di App Mode.');
    }

    public function test_dashboard_shows_the_dashboard_warning_without_the_welcome(): void
    {
        $owner = $this->company()['owner'];

        $html = $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('dashboard ini', $html);
        $this->assertStringNotContainsString('Welcome to W.O.S', $html);
    }

    public function test_wos_entry_popups_switch_turns_every_popup_off(): void
    {
        Config::set('entry_popups.enabled', false);

        $this->get(route('public.home'))->assertOk()->assertDontSee('Masih tahap uji coba');

        $aldora = $this->company()['aldora'];
        $this->actingAs($aldora)->get(route('employee.home'))
            ->assertOk()
            ->assertDontSee('Masih tahap uji coba')
            ->assertDontSee('Welcome to W.O.S');
    }

    public function test_wos_preview_mode_switch_turns_warnings_off_but_keeps_the_welcome(): void
    {
        Config::set('entry_popups.preview_mode', false);

        $aldora = $this->company()['aldora'];
        $html = $this->actingAs($aldora)->get(route('employee.home'))->assertOk()->getContent();

        $this->assertStringContainsString('Welcome to W.O.S', $html);
        $this->assertStringNotContainsString('Masih tahap uji coba', $html);

        $this->get(route('public.home'))->assertOk()->assertDontSee('Masih tahap uji coba');
    }

    public function test_popups_do_not_show_on_error_pages(): void
    {
        $this->get('/halaman-tidak-ada')
            ->assertNotFound()
            ->assertDontSee('Masih tahap uji coba');
    }

    public function test_popups_do_not_show_on_the_dashboard_lock_screen(): void
    {
        $owner = $this->company()['owner'];
        $this->actingAs($owner)->post(route('dashboard.lock.lock'));

        $this->get(route('owner.dashboard'))
            ->assertRedirect(route('dashboard.lock.show'));

        $this->get(route('dashboard.lock.show'))
            ->assertOk()
            ->assertDontSee('Masih tahap uji coba');
    }

    public function test_popups_do_not_show_while_a_password_change_is_required(): void
    {
        $user = $this->makeUser('karyawan', [], null, ['must_change_password' => true]);

        $this->actingAs($user)->get(route('employee.profile.index'))
            ->assertOk()
            ->assertDontSee('Masih tahap uji coba')
            ->assertDontSee('Welcome to W.O.S');
    }

    public function test_popup_text_is_escaped(): void
    {
        Config::set('entry_popups.notice.title', 'Aman <script>alert(1)</script>');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Aman', false);
    }

    /** Smoke test: 5 akun demo (Owner, Manajer, HRD, dua Karyawan) tetap bisa buka App Mode & dashboard tanpa error walau popup aktif. */
    public function test_smoke_all_five_demo_accounts_can_still_open_app_mode(): void
    {
        foreach ($this->company() as $user) {
            $this->actingAs($user)->get(route('employee.home'))->assertOk();
        }
    }
}
