<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Semua halaman area Owner tertutup untuk non-Owner; dashboard dan struktur organisasi
 * dirender untuk Owner.
 */
class OwnerAreaAccessTest extends TestCase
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

    public function test_every_owner_page_is_forbidden_for_non_owners(): void
    {
        $urls = [
            ['get', route('owner.dashboard')],
            ['get', route('owner.employees.index')],
            ['get', route('owner.employees.create')],
            ['get', route('owner.employees.edit', $this->p['aldora'])],
            ['get', route('owner.organization')],
            ['get', route('owner.employees.access.edit', $this->p['aldora'])],
            ['patch', route('owner.employees.access.update', $this->p['aldora'])],
            ['get', route('owner.office-settings.edit')],
            ['patch', route('owner.office-settings.update')],
            ['get', route('owner.contact-messages.index')],
            ['post', route('owner.employees.store')],
            ['delete', route('owner.employees.destroy', $this->p['aldora'])],
        ];

        foreach (['manajer', 'hrd', 'aldora', 'gepeng'] as $who) {
            $this->actingAs($this->p[$who]);

            foreach ($urls as [$method, $url]) {
                $this->{$method}($url)->assertForbidden();
            }
        }

        $this->assertSame(5, User::count());
    }

    public function test_owner_dashboard_and_organization_pages_render(): void
    {
        $this->actingAs($this->p['owner'])->get(route('owner.dashboard'))->assertOk();
        $this->get(route('owner.organization'))->assertOk()->assertSee('Kanaya')->assertSee('Aldora');
    }
}
