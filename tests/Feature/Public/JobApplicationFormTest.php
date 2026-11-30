<?php

namespace Tests\Feature\Public;

use App\Models\JobApplication;
use App\Models\JobOpening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Form lamar kerja publik: validasi, status awal "baru", penolakan lowongan draft/tutup,
 * dan pembatasan frekuensi.
 */
class JobApplicationFormTest extends TestCase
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

    public function test_job_application_requires_name_and_email(): void
    {
        $this->opening();

        $this->post('/karir/social-media-specialist/lamar', [])
            ->assertSessionHasErrors(['name', 'email']);

        $this->post('/karir/social-media-specialist/lamar', ['name' => 'Budi', 'email' => 'bukan-email'])
            ->assertSessionHasErrors(['email']);

        $this->assertSame(0, JobApplication::count());
    }

    public function test_valid_job_application_is_saved_with_status_baru(): void
    {
        $opening = $this->opening();

        $this->post('/karir/social-media-specialist/lamar', [
            'name' => 'Budi Pelamar',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'message' => 'Saya tertarik.',
        ])->assertSessionHas('status')->assertRedirect()->assertSessionHasNoErrors();

        $application = JobApplication::firstOrFail();
        $this->assertSame($opening->id, $application->job_opening_id);
        $this->assertSame('Budi Pelamar', $application->name);
        $this->assertSame('baru', $application->status);
    }

    public function test_cannot_apply_to_a_draft_or_closed_opening(): void
    {
        $this->opening(['slug' => 'draft', 'status' => 'draft']);
        $this->opening(['slug' => 'ditutup', 'status' => 'closed']);

        foreach (['draft', 'ditutup'] as $slug) {
            $this->post("/karir/{$slug}/lamar", ['name' => 'Budi', 'email' => 'budi@example.com'])->assertNotFound();
        }

        $this->assertSame(0, JobApplication::count());
    }

    public function test_job_application_is_throttled_after_five_requests_per_minute(): void
    {
        $this->opening();
        $payload = ['name' => 'Budi', 'email' => 'budi@example.com'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/karir/social-media-specialist/lamar', $payload)->assertRedirect();
        }

        $this->post('/karir/social-media-specialist/lamar', $payload)->assertStatus(429);
        $this->assertSame(5, JobApplication::count());
    }
}
