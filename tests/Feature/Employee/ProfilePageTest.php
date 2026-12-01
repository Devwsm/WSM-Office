<?php

namespace Tests\Feature\Employee;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Halaman Profil di App Mode karyawan.
 */
class ProfilePageTest extends TestCase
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

    public function test_profile_page_shows_the_account_details(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('employee.profile.index'))
            ->assertOk()
            ->assertSee('Aldora')
            ->assertSee('aldora@wsm.local');
    }

    public function test_profile_page_renders_a_member_card_with_the_employee_details(): void
    {
        $user = $this->p['aldora'];
        $user->update(['job_title' => 'Social Media', 'division' => 'Marketing', 'join_date' => '2024-03-04']);

        $this->actingAs($user)->get(route('employee.profile.index'))
            ->assertOk()
            ->assertSee('aria-label="Kartu member Aldora"', false)
            ->assertSee('Social Media')
            ->assertSee('Marketing')
            ->assertSee('Kanaya')
            ->assertSee('aldora@wsm.local')
            ->assertSee('Sisa Cuti Tahunan')
            ->assertSee('WSM-' . str_pad((string) $user->id, 4, '0', STR_PAD_LEFT))
            ->assertSee('Bergabung Mar 2024');
    }

    public function test_member_card_hides_optional_fields_that_are_empty(): void
    {
        $user = $this->p['aldora'];
        $user->update(['division' => null, 'manager_id' => null, 'join_date' => null]);

        $this->actingAs($user)->get(route('employee.profile.index'))
            ->assertOk()
            ->assertDontSee('>Divisi<', false)
            ->assertDontSee('>Atasan<', false)
            ->assertDontSee('Bergabung');
    }

    public function test_photo_upload_control_is_a_camera_button_on_the_card(): void
    {
        $this->actingAs($this->p['aldora'])->get(route('employee.profile.index'))
            ->assertOk()
            ->assertSee('action="' . route('employee.profile.avatar.update') . '"', false)
            ->assertSee('name="photo"', false)
            ->assertDontSee('avatar-remove-form', false);
    }

    public function test_personal_colors_form_lists_every_color_grouped_with_a_preview(): void
    {
        $page = $this->actingAs($this->p['aldora'])->get(route('employee.profile.index'))->assertOk();

        $page->assertSee('Pratinjau')->assertSee('Simpan Warna')->assertSee('Tampilan')->assertSee('Status');

        foreach (\App\Models\User::THEME_DEFAULTS as $key => $default) {
            $page->assertSee('name="' . $key . '"', false);
        }

        $page->assertSee('type="color"', false);
    }
}