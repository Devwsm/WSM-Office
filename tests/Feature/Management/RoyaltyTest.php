<?php

namespace Tests\Feature\Management;

use App\Models\RoyaltyEntry;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Royalty: CRUD, filter status, dan validasi.
 */
class RoyaltyTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    /** @var array{owner:User,manajer:User,hrd:User,aldora:User,gepeng:User} */
    private array $p;

    private FilesystemAdapter $disk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeWorkday();
        $this->officeSetting();
        $this->disk = Storage::fake('local');
        Storage::fake('public');
        $this->p = $this->company();
    }

    public function test_royalty_crud_status_filter_and_validation(): void
    {
        $kanaya = $this->actingAs($this->p['manajer']);
        $payload = fn(array $o = []) => array_merge([
            'title' => 'Single Hujan',
            'period' => '2026-08',
            'source' => 'Spotify',
            'status' => 'Estimated',
            'gross' => 10000000,
            'share_pct' => 40,
            'recoup' => 1000000,
            'note' => 'Q3',
        ], $o);

        $kanaya->get(route('dashboard.royalty.create'))->assertOk();
        foreach (RoyaltyEntry::STATUSES as $i => $status) {
            $kanaya->post(route('dashboard.royalty.store'), $payload(['title' => "Lagu {$i}", 'status' => $status]))->assertRedirect(route('dashboard.royalty.index'));
        }
        $this->assertDatabaseCount('royalty_entries', 4);

        $kanaya->get(route('dashboard.royalty.index'))->assertOk();
        foreach (RoyaltyEntry::STATUSES as $i => $status) {
            $kanaya->get(route('dashboard.royalty.index', ['status' => $status]))
                ->assertOk()->assertSee("Lagu {$i}");
        }
        $kanaya->get(route('dashboard.royalty.index', ['status' => 'Paid']))->assertDontSee('Lagu 0');

        $entry = RoyaltyEntry::where('title', 'Lagu 0')->firstOrFail();
        $kanaya->get(route('dashboard.royalty.edit', $entry))->assertOk();
        $kanaya->patch(route('dashboard.royalty.update', $entry), $payload(['title' => 'Lagu Revisi', 'status' => 'Paid']))->assertRedirect();
        $this->assertSame('Paid', $entry->fresh()->status);
        $kanaya->delete(route('dashboard.royalty.destroy', $entry))->assertRedirect();
        $this->assertDatabaseCount('royalty_entries', 3);

        $kanaya->post(route('dashboard.royalty.store'), $payload(['share_pct' => 101]))->assertSessionHasErrors('share_pct');
        $kanaya->post(route('dashboard.royalty.store'), $payload(['status' => 'Lunas']))->assertSessionHasErrors('status');
        $kanaya->post(route('dashboard.royalty.store'), $payload(['period' => 'Agustus']))->assertSessionHasErrors('period');
        $kanaya->post(route('dashboard.royalty.store'), $payload(['gross' => -1]))->assertSessionHasErrors('gross');
        $kanaya->post(route('dashboard.royalty.store'), $payload(['title' => '']))->assertSessionHasErrors('title');
    }
}
