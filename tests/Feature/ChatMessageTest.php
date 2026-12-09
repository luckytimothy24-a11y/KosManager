<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Message;
use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ChatMessageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $tenant;

    private User $otherOwner;

    private Kos $kos;

    private Kamar $kamar;

    private Penghuni $penghuni;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->otherOwner = User::factory()->create(['role' => 'owner']);
        $this->tenant = User::factory()->create(['role' => 'pencari']);
        $this->kos = Kos::factory()->create(['owner_id' => $this->owner->id, 'status' => 'active']);
        $this->kamar = Kamar::factory()->create(['kos_id' => $this->kos->id, 'status' => 'occupied']);
        $this->penghuni = Penghuni::factory()->create([
            'user_id' => $this->tenant->id,
            'kos_id' => $this->kos->id,
            'kamar_id' => $this->kamar->id,
            'status' => 'active',
        ]);
    }

    public function test_tenant_can_open_chat_page_with_owner(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'AC kamar saya rusak',
        ]);

        $response = $this->actingAs($this->tenant)->get(route('tenant.messages.index'));

        $response->assertOk();
        $response->assertSee('Chat dengan Owner');
        $response->assertSee($this->owner->name);
        $response->assertSee('AC kamar saya rusak');
        $response->assertSee('Kirim ke Owner');
        $response->assertSee('name="kos_id" value="'.$this->kos->id.'"', false);
        $response->assertDontSee('Topik (opsional)');
        $response->assertDontSee('aria-label="Pilih topik pesan"', false);
        $response->assertDontSee('<input type="hidden" name="category"', false);
        $response->assertDontSee('<input type="radio" name="category"', false);
    }

    public function test_tenant_chat_uses_honest_private_status_and_quick_replies(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'category' => null,
            'message' => 'Halo owner',
        ]);

        $response = $this->actingAs($this->tenant)->get(route('tenant.messages.index'));

        $response->assertOk();
        // Status tidak boleh mengklaim owner sedang online.
        $response->assertSee('Chat privat');
        $response->assertDontSee('Terhubung');
        // Quick reply penghuni aktif + CTA tagihan.
        $response->assertSee('Balasan cepat');
        $response->assertSee('Ada kendala di kamar');
        $response->assertSee('aria-label="Lihat tagihan"', false);
        $response->assertSee(route('tenant.tagihan.index'), false);
        $response->assertSee('aria-label="Ke pesan terbaru"', false);
    }

    public function test_non_resident_chat_shows_booking_cta_and_seeker_quick_replies(): void
    {
        $seeker = User::factory()->create(['role' => 'pencari']);

        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $seeker->id,
            'receiver_id' => $this->owner->id,
            'category' => null,
            'message' => 'Halo, masih ada kamar?',
        ]);

        $response = $this->actingAs($seeker)->get(route('tenant.messages.index', ['kos' => $this->kos->id]));

        $response->assertOk();
        $response->assertSee('Calon penghuni');
        $response->assertSee('Kamar masih tersedia?');
        $response->assertSee('aria-label="Ajukan booking"', false);
        $response->assertSee(route('tenant.booking.create', ['kos_id' => $this->kos->id]), false);
        $response->assertDontSee('Terhubung');
    }

    public function test_unread_divider_only_appears_on_first_open(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->owner->id,
            'receiver_id' => $this->tenant->id,
            'category' => null,
            'message' => 'Balasan owner yang belum dibaca',
            'read_at' => null,
        ]);

        $first = $this->actingAs($this->tenant)->get(route('tenant.messages.index'));
        $first->assertOk()->assertSee('Pesan baru');
        // Badge unread di daftar samping langsung bersih untuk thread aktif.
        $first->assertDontSee('absolute -top-1 -right-1 flex h-5', false);

        // Setelah dibuka, pesan ditandai read dan pemisah tidak muncul lagi.
        $second = $this->actingAs($this->tenant)->get(route('tenant.messages.index'));
        $second->assertOk()->assertDontSee('Pesan baru');
    }

    public function test_feed_endpoint_returns_new_messages_and_marks_them_read(): void
    {
        $message = Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->owner->id,
            'receiver_id' => $this->tenant->id,
            'category' => null,
            'message' => 'Balasan owner untuk append',
            'read_at' => null,
        ]);

        $response = $this->actingAs($this->tenant)
            ->getJson(route('tenant.messages.feed', ['kos' => $this->kos->id, 'since' => 0]));

        $response->assertOk()
            ->assertJsonPath('data.new_count', 1)
            ->assertJsonPath('data.latest_id', $message->id);

        $this->assertStringContainsString('Balasan owner untuk append', $response->json('data.html'));
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_tenant_can_send_message_without_topic(): void
    {
        $response = $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'message' => 'Halo owner, saya ingin bertanya.',
        ]);

        $response->assertRedirect(route('tenant.messages.index', ['kos' => $this->kos->id]));
        $this->assertDatabaseHas('messages', [
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'category' => null,
            'message' => 'Halo owner, saya ingin bertanya.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->owner->id,
            'type' => 'message',
        ]);
    }

    public function test_unpublished_kos_thread_keeps_history_but_disables_composer_and_dead_links(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'category' => null,
            'message' => 'Riwayat chat tetap ada',
        ]);

        $this->kos->update(['status' => 'inactive']);

        $response = $this->actingAs($this->tenant)
            ->get(route('tenant.messages.index', ['kos' => $this->kos->id]));

        $response->assertOk();
        $response->assertSee('Kos ini sedang tidak tayang');
        $response->assertSee('Pesan baru dinonaktifkan');
        $response->assertSee('Riwayat chat tetap ada');
        $response->assertDontSee('Kirim ke Owner');
        $response->assertDontSee('name="kos_id"', false);
        $response->assertDontSee(route('tenant.kos.show', $this->kos), false);
    }

    public function test_unpublished_kos_empty_thread_hides_starter_prompts(): void
    {
        $this->kos->update(['status' => 'inactive']);

        $response = $this->actingAs($this->tenant)
            ->get(route('tenant.messages.index', ['kos' => $this->kos->id]));

        $response->assertOk();
        $response->assertSee('Pesan baru dinonaktifkan');
        $response->assertSee('Kos ini sedang tidak tayang');
        $response->assertDontSee('Mulai percakapan dengan');
        $response->assertDontSee('AC atau air bermasalah');
    }

    public function test_tenant_can_send_message_to_owner(): void
    {
        $response = $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'message' => 'Bisa perbaiki lampu kamar?',
            'category' => 'fasilitas',
        ]);

        $response->assertRedirect(route('tenant.messages.index', ['kos' => $this->kos->id]));
        $this->assertDatabaseHas('messages', [
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'category' => 'fasilitas',
            'message' => 'Bisa perbaiki lampu kamar?',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->owner->id,
            'type' => 'message',
        ]);
    }

    public function test_tenant_without_active_penghuni_cannot_send_message(): void
    {
        $this->penghuni->update(['status' => 'inactive']);

        $response = $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'message' => 'Halo owner',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_owner_sees_conversation_with_tenant(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Pintu kamar macet',
        ]);

        $response = $this->actingAs($this->owner)->get(route('owner.messages.index'));

        $response->assertOk();
        $response->assertSee($this->tenant->name);
        $response->assertSee('Pintu kamar macet');
        $response->assertSee('1'); // unread badge
    }

    public function test_owner_can_reply_to_tenant_message(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Pintu kamar macet',
        ]);

        $response = $this->actingAs($this->owner)->post(route('owner.messages.reply', $this->tenant), [
            'message' => 'Nanti kami perbaiki.',
        ]);

        $response->assertRedirect(route('owner.messages.show', ['tenant' => $this->tenant, 'kos' => $this->kos->id]));
        $this->assertDatabaseHas('messages', [
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->owner->id,
            'receiver_id' => $this->tenant->id,
            'message' => 'Nanti kami perbaiki.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->tenant->id,
            'type' => 'message',
        ]);
    }

    public function test_owner_cannot_reply_to_unrelated_tenant(): void
    {
        $stranger = User::factory()->create(['role' => 'pencari']);

        $response = $this->actingAs($this->owner)->post(route('owner.messages.reply', $stranger), [
            'message' => 'Halo',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_other_owner_cannot_view_tenant_conversation(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Rahasia',
        ]);

        $response = $this->actingAs($this->otherOwner)->get(route('owner.messages.show', $this->tenant));

        $response->assertForbidden();
    }

    public function test_reading_conversation_marks_owner_messages_and_incoming_as_read(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Dari tenant',
            'read_at' => null,
        ]);

        $this->actingAs($this->owner)->get(route('owner.messages.show', $this->tenant));

        $this->assertDatabaseHas('messages', [
            'kos_id' => $this->kos->id,
            'receiver_id' => $this->owner->id,
        ]);
        $this->assertNotNull(Message::where('kos_id', $this->kos->id)->where('receiver_id', $this->owner->id)->first()->read_at);
    }

    public function test_owner_chat_shows_private_status_and_unread_divider_only_on_first_open(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'category' => null,
            'message' => 'Pesan tenant belum dibaca',
            'read_at' => null,
        ]);

        $first = $this->actingAs($this->owner)->get(route('owner.messages.show', [
            'tenant' => $this->tenant,
            'kos' => $this->kos->id,
        ]));

        $first->assertOk();
        $first->assertSee('Chat privat');
        $first->assertDontSee('Chat Aktif');
        $first->assertSee('Balasan Cepat');
        $first->assertSee('aria-label="Ke pesan terbaru"', false);
        $first->assertSee('Pesan baru');

        // Setelah dibuka, pesan ditandai read dan pemisah tidak muncul lagi.
        $second = $this->actingAs($this->owner)->get(route('owner.messages.show', [
            'tenant' => $this->tenant,
            'kos' => $this->kos->id,
        ]));

        $second->assertOk();
        $second->assertDontSee('Pesan baru');
    }

    public function test_messages_to_different_owners_stay_in_separate_threads(): void
    {
        $ownerB = User::factory()->create(['role' => 'owner']);
        $kosB = Kos::factory()->create(['owner_id' => $ownerB->id, 'status' => 'active']);
        $kamarB = Kamar::factory()->create(['kos_id' => $kosB->id, 'status' => 'occupied']);
        Penghuni::factory()->create([
            'user_id' => $this->tenant->id,
            'kos_id' => $kosB->id,
            'kamar_id' => $kamarB->id,
            'status' => 'active',
        ]);

        // Chat ke owner kos A
        $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'message' => 'Pesan untuk owner A',
            'kos_id' => $this->kos->id,
        ])->assertRedirect(route('tenant.messages.index', ['kos' => $this->kos->id]));

        // Chat ke owner kos B
        $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'message' => 'Pesan untuk owner B',
            'kos_id' => $kosB->id,
        ])->assertRedirect(route('tenant.messages.index', ['kos' => $kosB->id]));

        $this->assertDatabaseHas('messages', [
            'kos_id' => $this->kos->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Pesan untuk owner A',
        ]);
        $this->assertDatabaseHas('messages', [
            'kos_id' => $kosB->id,
            'receiver_id' => $ownerB->id,
            'message' => 'Pesan untuk owner B',
        ]);

        // Thread A aktif: panel & form menunjuk kos A (bukan kos B)
        $responseA = $this->actingAs($this->tenant)->get(route('tenant.messages.index', ['kos' => $this->kos->id]));
        $responseA->assertOk();
        $responseA->assertSee('Pesan untuk owner A');
        $responseA->assertSee('name="kos_id" value="'.$this->kos->id.'"', false);
        $responseA->assertSee($this->owner->name);

        // Thread B aktif: panel & form menunjuk kos B
        $responseB = $this->actingAs($this->tenant)->get(route('tenant.messages.index', ['kos' => $kosB->id]));
        $responseB->assertOk();
        $responseB->assertSee('Pesan untuk owner B');
        $responseB->assertSee('name="kos_id" value="'.$kosB->id.'"', false);
        $responseB->assertSee($ownerB->name);

        // Owner A tidak melihat pesan ke owner B
        $this->actingAs($this->owner)->get(route('owner.messages.show', ['tenant' => $this->tenant, 'kos' => $this->kos->id]))
            ->assertOk()
            ->assertSee('Pesan untuk owner A')
            ->assertDontSee('Pesan untuk owner B');

        $this->actingAs($ownerB)->get(route('owner.messages.show', ['tenant' => $this->tenant, 'kos' => $kosB->id]))
            ->assertOk()
            ->assertSee('Pesan untuk owner B')
            ->assertDontSee('Pesan untuk owner A');
    }

    public function test_tenant_can_send_to_active_kos_as_presales(): void
    {
        $strangerOwner = User::factory()->create(['role' => 'owner']);
        $strangerKos = Kos::factory()->create(['owner_id' => $strangerOwner->id, 'status' => 'active']);

        $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'message' => 'Halo stranger',
            'kos_id' => $strangerKos->id,
        ])->assertRedirect(route('tenant.messages.index', ['kos' => $strangerKos->id]));

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_tenant_cannot_send_to_inactive_kos(): void
    {
        $strangerOwner = User::factory()->create(['role' => 'owner']);
        $strangerKos = Kos::factory()->create(['owner_id' => $strangerOwner->id, 'status' => 'inactive']);

        $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'message' => 'Halo stranger',
            'kos_id' => $strangerKos->id,
        ])->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_owner_conversation_is_bound_to_messages_owner_id(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Riwayat bersama owner lama',
        ]);

        // Kepemilikan kos berpindah: owner percakapan tidak ikut berpindah.
        $this->kos->update(['owner_id' => $this->otherOwner->id]);

        $this->actingAs($this->owner)
            ->get(route('owner.messages.index'))
            ->assertOk()
            ->assertSee('Riwayat bersama owner lama');

        $this->actingAs($this->otherOwner)
            ->get(route('owner.messages.index'))
            ->assertOk()
            ->assertDontSee('Riwayat bersama owner lama');
    }

    public function test_tenant_latest_endpoint_accepts_kos_and_since_together(): void
    {
        $message = Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->owner->id,
            'receiver_id' => $this->tenant->id,
            'message' => 'Balasan owner untuk polling',
        ]);

        $this->actingAs($this->tenant)
            ->getJson(route('tenant.messages.latest', ['kos' => $this->kos->id, 'since' => 0]))
            ->assertOk()
            ->assertJsonPath('data.latest_id', $message->id)
            ->assertJsonPath('data.new_count', 1);
    }

    public function test_tenant_latest_without_kos_uses_conversation_owner_after_transfer(): void
    {
        $message = Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->owner->id,
            'receiver_id' => $this->tenant->id,
            'message' => 'Pesan sebelum owner berganti',
        ]);

        // Fallback tanpa ?kos= tetap memakai owner percakapan lama.
        $this->kos->update(['owner_id' => $this->otherOwner->id]);

        $this->actingAs($this->tenant)
            ->getJson(route('tenant.messages.latest'))
            ->assertOk()
            ->assertJsonPath('data.latest_id', $message->id)
            ->assertJsonPath('data.new_count', 1);
    }

    public function test_tenant_reply_after_ownership_transfer_stays_with_conversation_owner(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Pesan sebelum owner berganti',
        ]);

        // Kepemilikan kos berpindah, tetapi thread tetap milik owner percakapan.
        $this->kos->update(['owner_id' => $this->otherOwner->id]);

        $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'kos_id' => $this->kos->id,
            'message' => 'Pesan setelah owner berganti',
        ])->assertRedirect(route('tenant.messages.index', ['kos' => $this->kos->id]));

        $this->assertDatabaseHas('messages', [
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Pesan setelah owner berganti',
        ]);
        $this->assertDatabaseMissing('messages', [
            'kos_id' => $this->kos->id,
            'owner_id' => $this->otherOwner->id,
        ]);

        // Riwayat lama dan pesan baru tetap satu thread di sisi tenant.
        $this->actingAs($this->tenant)
            ->get(route('tenant.messages.index', ['kos' => $this->kos->id]))
            ->assertOk()
            ->assertSee('Pesan sebelum owner berganti')
            ->assertSee('Pesan setelah owner berganti');

        $this->actingAs($this->owner)
            ->get(route('owner.messages.index'))
            ->assertOk()
            ->assertSee('Pesan setelah owner berganti');

        $this->actingAs($this->otherOwner)
            ->get(route('owner.messages.index'))
            ->assertOk()
            ->assertDontSee('Pesan setelah owner berganti');
    }

    public function test_new_tenant_thread_after_ownership_transfer_targets_current_kos_owner(): void
    {
        // Belum ada riwayat chat: thread baru wajar ditujukan ke pemilik kos saat ini.
        $this->kos->update(['owner_id' => $this->otherOwner->id]);

        $this->actingAs($this->tenant)->post(route('tenant.messages.store'), [
            'kos_id' => $this->kos->id,
            'message' => 'Halo pengelola baru',
        ])->assertRedirect(route('tenant.messages.index', ['kos' => $this->kos->id]));

        $this->assertDatabaseHas('messages', [
            'kos_id' => $this->kos->id,
            'owner_id' => $this->otherOwner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->otherOwner->id,
            'message' => 'Halo pengelola baru',
        ]);
    }

    public function test_ask_page_shows_conversation_owner_after_ownership_transfer(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Pertanyaan sebelum owner berganti',
        ]);

        $this->kos->update(['owner_id' => $this->otherOwner->id]);

        // Form "Tanya Owner" harus menampilkan lawan chat yang sebenarnya,
        // bukan pemilik kos yang baru.
        $this->actingAs($this->tenant)
            ->get(route('tenant.kos.ask', $this->kos))
            ->assertOk()
            ->assertSee($this->owner->name)
            ->assertDontSee($this->otherOwner->name)
            ->assertSee('Topik Pertanyaan')
            ->assertSee('aria-label="Topik pertanyaan"', false)
            ->assertSee('<input type="hidden" name="category"', false)
            ->assertDontSee('<input type="radio" name="category"', false);
    }

    public function test_owner_inbox_unread_excludes_owner_own_reply(): void
    {
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->tenant->id,
            'receiver_id' => $this->owner->id,
            'message' => 'Pesan masuk dari tenant',
        ]);
        Message::factory()->create([
            'kos_id' => $this->kos->id,
            'owner_id' => $this->owner->id,
            'sender_id' => $this->owner->id,
            'receiver_id' => $this->tenant->id,
            'message' => 'Balasan owner',
        ]);

        $this->actingAs($this->owner)
            ->get(route('owner.messages.index'))
            ->assertOk()
            ->assertSee('1 BARU')
            ->assertDontSee('2 BARU');
    }
}
