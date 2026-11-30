<?php

namespace Tests\Feature\Public;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Form kontak publik: validasi, pesan tersimpan berstatus baru, dan pembatasan frekuensi.
 */
class ContactFormTest extends TestCase
{
    use CreatesWsmFixtures;
    use RefreshDatabase;

    public function test_contact_form_validates_input(): void
    {
        $this->post('/kontak', [])->assertSessionHasErrors(['name', 'email', 'message']);
        $this->post('/kontak', ['name' => 'A', 'email' => 'salah', 'message' => 'x'])->assertSessionHasErrors(['email']);
        $this->post('/kontak', ['name' => 'A', 'email' => 'a@example.com', 'message' => str_repeat('x', 2001)])
            ->assertSessionHasErrors(['message']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_valid_contact_message_is_stored_as_unread(): void
    {
        $this->post('/kontak', [
            'name' => 'Sari',
            'email' => 'sari@example.com',
            'message' => 'Halo, mau tanya layanan.',
        ])->assertSessionHas('status')->assertRedirect()->assertSessionHasNoErrors();

        $message = ContactMessage::firstOrFail();
        $this->assertSame('baru', $message->status);
        $this->assertNull($message->read_at);
        $this->assertSame('Sari', $message->name);
    }

    public function test_contact_form_is_throttled_after_five_requests_per_minute(): void
    {
        $payload = ['name' => 'Sari', 'email' => 'sari@example.com', 'message' => 'Halo'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/kontak', $payload)->assertRedirect();
        }

        $this->post('/kontak', $payload)->assertStatus(429);
        $this->assertSame(5, ContactMessage::count());
    }
}
