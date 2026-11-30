<?php

namespace Tests\Feature\Public;

use App\Models\JobOpening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Daftar karir dan detail lowongan: hanya lowongan terbit yang tampil.
 */
class CareersPageTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    private function opening(array $attributes = []): JobOpening
    {
        return JobOpening::create(array_merge([
            'title' => 'Social Media Specialist',
            'slug' => 'social-media-specialist',
            'division' => 'Marketing',
            'employment_type' => 'full_time',
            'description' => 'Mengelola akun sosial media WSM.',
            'requirements' => 'Paham konten musik.',
            'status' => 'published',
            'published_at' => now(),
        ], $attributes));
    }

    public function test_careers_list_shows_only_published_openings(): void
    {
        $this->opening(['title' => 'Lowongan Tayang', 'slug' => 'lowongan-tayang']);
        $this->opening(['title' => 'Lowongan Draft Rahasia', 'slug' => 'draft', 'status' => 'draft', 'published_at' => null]);
        $this->opening(['title' => 'Lowongan Sudah Ditutup', 'slug' => 'ditutup', 'status' => 'closed', 'closed_at' => now()]);

        $this->get('/karir')
            ->assertOk()
            ->assertSee('Lowongan Tayang')
            ->assertDontSee('Lowongan Draft Rahasia')
            ->assertDontSee('Lowongan Sudah Ditutup');
    }

    public function test_published_opening_detail_is_visible_and_draft_or_closed_return_404(): void
    {
        $this->opening();
        $this->opening(['slug' => 'draft', 'title' => 'Draft', 'status' => 'draft']);
        $this->opening(['slug' => 'ditutup', 'title' => 'Ditutup', 'status' => 'closed']);

        $this->get('/karir/social-media-specialist')
            ->assertOk()
            ->assertSee('Social Media Specialist')
            ->assertSee('Mengelola akun sosial media WSM.');

        $this->get('/karir/draft')->assertNotFound();
        $this->get('/karir/ditutup')->assertNotFound();
        $this->get('/karir/tidak-ada-sama-sekali')->assertNotFound();
    }
}
