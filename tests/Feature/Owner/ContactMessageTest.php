<?php

namespace Tests\Feature\Owner;

use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesWsmFixtures;
use Tests\TestCase;

/**
 * Pesan Kontak dari form publik: daftar untuk Owner/Developer, tandai dibaca, dan hapus
 * (popup konfirmasi di halaman, tercatat di Audit Log).
 */
class ContactMessageTest extends TestCase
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

    public function test_owner_sees_contact_messages_and_marks_them_read(): void
    {
        $unread = ContactMessage::create(['name' => 'Sari', 'email' => 'sari@example.com', 'message' => 'Halo WSM', 'status' => 'baru']);
        ContactMessage::create(['name' => 'Tono', 'email' => 'tono@example.com', 'message' => 'Sudah dibaca', 'status' => 'dibaca', 'read_at' => now()]);

        $this->assertSame(1, ContactMessage::unreadCount());

        $this->actingAs($this->p['owner'])->get(route('owner.contact-messages.index'))
            ->assertOk()
            ->assertSee('Halo WSM')
            ->assertSee('Sudah dibaca');

        $this->post(route('owner.contact-messages.markRead', $unread))
            ->assertSessionHas('status', 'Pesan dari Sari ditandai sudah dibaca.');

        $unread->refresh();
        $this->assertSame('dibaca', $unread->status);
        $this->assertNotNull($unread->read_at);
        $this->assertSame(0, ContactMessage::unreadCount());
    }

    public function test_public_contact_form_message_reaches_the_owner_inbox(): void
    {
        Auth::logout();
        $this->post('/kontak', ['name' => 'Rina', 'email' => 'rina@example.com', 'message' => 'Tanya kerja sama'])->assertRedirect();

        $this->actingAs($this->p['owner'])->get(route('owner.contact-messages.index'))
            ->assertOk()
            ->assertSee('Tanya kerja sama');
    }

    public function test_owner_can_delete_a_contact_message_and_the_unread_badge_updates(): void
    {
        $unread = ContactMessage::create(['name' => 'Sari', 'email' => 'sari@example.com', 'message' => 'Halo WSM', 'status' => 'baru']);
        $read = ContactMessage::create(['name' => 'Tono', 'email' => 'tono@example.com', 'message' => 'Sudah dibaca', 'status' => 'dibaca']);

        $this->actingAs($this->p['owner'])
            ->delete(route('owner.contact-messages.destroy', $unread))
            ->assertRedirect(route('owner.contact-messages.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('contact_messages', ['id' => $unread->id]);
        $this->assertDatabaseHas('contact_messages', ['id' => $read->id]);
        $this->assertSame(0, ContactMessage::unreadCount());
    }

    public function test_deleting_a_contact_message_is_written_to_the_audit_log_without_its_content(): void
    {
        $message = ContactMessage::create(['name' => 'Sari', 'email' => 'sari@example.com', 'message' => 'Isi rahasia pesan', 'status' => 'baru']);

        $this->actingAs($this->p['owner'])->delete(route('owner.contact-messages.destroy', $message));

        $log = AuditLog::query()->where('action', 'Pesan kontak dihapus')->firstOrFail();

        $this->assertSame($this->p['owner']->id, $log->actor_id);
        $this->assertStringContainsString('Sari', $log->detail);
        $this->assertStringContainsString('belum dibaca', $log->detail);
        $this->assertStringNotContainsString('Isi rahasia pesan', $log->detail);
        $this->assertStringNotContainsString('sari@example.com', $log->detail);
    }

    public function test_contact_message_list_asks_for_confirmation_before_deleting(): void
    {
        $message = ContactMessage::create(['name' => 'Sari', 'email' => 'sari@example.com', 'message' => 'Halo WSM', 'status' => 'dibaca']);

        $this->actingAs($this->p['owner'])->get(route('owner.contact-messages.index'))
            ->assertOk()
            ->assertSee(route('owner.contact-messages.destroy', $message), false)
            ->assertSee('data-confirm-title="Hapus pesan ini?"', false)
            ->assertSee('data-confirm-danger="1"', false);
    }

    public function test_only_owner_or_developer_can_delete_contact_messages(): void
    {
        $message = ContactMessage::create(['name' => 'Sari', 'email' => 'sari@example.com', 'message' => 'Halo WSM', 'status' => 'baru']);

        $this->delete(route('owner.contact-messages.destroy', $message))->assertRedirect(route('login'));

        foreach (['manajer', 'hrd', 'aldora'] as $who) {
            $this->actingAs($this->p[$who])
                ->delete(route('owner.contact-messages.destroy', $message))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('contact_messages', ['id' => $message->id]);
        $this->assertSame(0, AuditLog::query()->where('action', 'Pesan kontak dihapus')->count());
    }

    public function test_deleting_an_unknown_contact_message_returns_404(): void
    {
        $this->actingAs($this->p['owner'])
            ->delete(route('owner.contact-messages.destroy', 999999))
            ->assertNotFound();
    }
}
