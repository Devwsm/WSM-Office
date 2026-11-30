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
}
