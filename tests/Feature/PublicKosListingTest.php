<?php

namespace Tests\Feature;

use App\Models\AdvertisingCampaign;
use App\Models\AdvertisingPackage;
use App\Models\Kamar;
use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicKosListingTest extends TestCase
{
    use RefreshDatabase;

    private User $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = User::factory()->create(['role' => 'pencari']);
    }

    private function publishedKos(string $name): Kos
    {
        return Kos::factory()->create([
            'name' => $name,
            'status' => 'active',
            'moderation_status' => 'approved',
        ]);
    }

    public function test_welcome_page_only_shows_published_kos(): void
    {
        $this->publishedKos('KOS TERBIT');
        Kos::factory()->create(['name' => 'KOS LEGACY', 'status' => 'active', 'moderation_status' => null]);
        Kos::factory()->create(['name' => 'KOS MENUNGGU', 'status' => 'active', 'moderation_status' => 'pending']);
        Kos::factory()->create(['name' => 'KOS NONAKTIF', 'status' => 'inactive', 'moderation_status' => 'approved']);

        $this->get('/')
            ->assertOk()
            ->assertSee('KOS TERBIT')
            ->assertSee('KOS LEGACY')
            ->assertDontSee('KOS MENUNGGU')
            ->assertDontSee('KOS NONAKTIF');
    }

    public function test_marketplace_only_shows_published_kos(): void
    {
        $this->publishedKos('KOS TERBIT');
        Kos::factory()->create(['name' => 'KOS MENUNGGU', 'status' => 'active', 'moderation_status' => 'pending']);
        Kos::factory()->create(['name' => 'KOS DITOLAK', 'status' => 'active', 'moderation_status' => 'rejected']);

        $this->actingAs($this->tenant)
            ->get(route('tenant.kos.index'))
            ->assertOk()
            ->assertSee('KOS TERBIT')
            ->assertDontSee('KOS MENUNGGU')
            ->assertDontSee('KOS DITOLAK');
    }

    public function test_pending_kos_detail_is_not_publicly_accessible(): void
    {
        $kos = Kos::factory()->create([
            'name' => 'KOS MENUNGGU',
            'status' => 'active',
            'moderation_status' => 'pending',
        ]);

        $this->actingAs($this->tenant)
            ->get(route('tenant.kos.show', $kos))
            ->assertNotFound();
    }

    public function test_approved_kos_detail_is_publicly_accessible(): void
    {
        $kos = $this->publishedKos('KOS TERBIT');

        $this->actingAs($this->tenant)
            ->get(route('tenant.kos.show', $kos))
            ->assertOk()
            ->assertSee('KOS TERBIT');
    }

    public function test_api_only_lists_published_kos(): void
    {
        $this->publishedKos('KOS TERBIT');
        Kos::factory()->create(['name' => 'KOS MENUNGGU', 'status' => 'active', 'moderation_status' => 'pending']);

        $response = $this->getJson('/api/v1/kos')->assertOk();

        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertContains('KOS TERBIT', $names);
        $this->assertNotContains('KOS MENUNGGU', $names);
    }

    public function test_booking_form_only_lists_published_kos(): void
    {
        $this->publishedKos('KOS TERBIT');
        Kos::factory()->create(['name' => 'KOS MENUNGGU', 'status' => 'active', 'moderation_status' => 'pending']);

        $this->actingAs($this->tenant)
            ->get(route('tenant.booking.create'))
            ->assertOk()
            ->assertSee('KOS TERBIT')
            ->assertDontSee('KOS MENUNGGU');
    }

    public function test_marketplace_promo_section_excludes_unpublished_kos(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'KOS PROMO PENDING',
            'status' => 'active',
            'moderation_status' => 'pending',
        ]);
        Kamar::factory()->create([
            'kos_id' => $kos->id,
            'status' => 'available',
            'monthly_price' => 500000,
        ]);

        AdvertisingCampaign::factory()->create([
            'owner_id' => $owner->id,
            'kos_id' => $kos->id,
            'package_id' => AdvertisingPackage::factory()->create(['placement' => 'marketplace'])->id,
            'is_sponsored' => true,
        ]);

        $this->actingAs($this->tenant)
            ->get(route('tenant.kos.index'))
            ->assertOk()
            ->assertDontSee('KOS PROMO PENDING');
    }

    public function test_booking_request_rejects_kos_pending_moderation(): void
    {
        $kos = Kos::factory()->create([
            'status' => 'active',
            'moderation_status' => 'pending',
        ]);
        $kamar = Kamar::factory()->create([
            'kos_id' => $kos->id,
            'status' => 'available',
        ]);

        $response = $this->actingAs($this->tenant)->post(route('tenant.booking.store'), [
            'kos_id' => $kos->id,
            'kamar_id' => $kamar->id,
            'start_date' => now()->addDays(5)->format('Y-m-d'),
            'end_date' => now()->addMonths(2)->format('Y-m-d'),
            'rental_type' => 'monthly',
            'identity_number' => '3201234567890001',
            'phone' => '08123456789',
            'address' => 'Jl Test No 1',
        ]);

        $response->assertSessionHasErrors('kos_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_published_scope_treats_null_moderation_as_legacy_approved(): void
    {
        $legacy = Kos::factory()->make(['status' => 'active', 'moderation_status' => null]);
        $approved = Kos::factory()->make(['status' => 'active', 'moderation_status' => 'approved']);
        $pending = Kos::factory()->make(['status' => 'active', 'moderation_status' => 'pending']);
        $inactive = Kos::factory()->make(['status' => 'inactive', 'moderation_status' => 'approved']);

        $this->assertTrue($legacy->isPublished());
        $this->assertTrue($approved->isPublished());
        $this->assertFalse($pending->isPublished());
        $this->assertFalse($inactive->isPublished());
    }
}
