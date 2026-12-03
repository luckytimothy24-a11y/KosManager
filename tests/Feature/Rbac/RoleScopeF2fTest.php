<?php

namespace Tests\Feature\Rbac;

use App\Models\Booking;
use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Pembayaran;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleScopeF2fTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_listing_is_scoped_but_route_binding_preserves_403(): void
    {
        $ownerA = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);

        $kosA = Kos::factory()->create(['owner_id' => $ownerA->id, 'status' => 'active']);
        $kosB = Kos::factory()->create(['owner_id' => $ownerB->id, 'status' => 'active']);

        $kamarA = Kamar::factory()->create(['kos_id' => $kosA->id, 'status' => 'available']);
        $kamarB = Kamar::factory()->create(['kos_id' => $kosB->id, 'status' => 'available']);

        $bookingB = Booking::factory()->create([
            'user_id' => User::factory()->create(['role' => 'pencari'])->id,
            'kos_id' => $kosB->id,
            'kamar_id' => $kamarB->id,
            'status' => 'pending',
        ]);

        $this->actingAs($ownerA);

        $visibleKamarIds = Kamar::query()->pluck('id')->all();
        $this->assertContains($kamarA->id, $visibleKamarIds);
        $this->assertNotContains($kamarB->id, $visibleKamarIds);

        // Binding bypass: policy tetap mengembalikan 403, bukan 404.
        $this->get(route('owner.booking.show', $bookingB))->assertForbidden();
    }

    public function test_pencari_cannot_see_other_tenant_booking_in_listing(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenantA = User::factory()->create(['role' => 'pencari']);
        $tenantB = User::factory()->create(['role' => 'pencari']);

        $kos = Kos::factory()->create(['owner_id' => $owner->id, 'status' => 'active']);
        $kamar = Kamar::factory()->create(['kos_id' => $kos->id, 'status' => 'available']);

        $bookingA = Booking::factory()->create([
            'user_id' => $tenantA->id,
            'kos_id' => $kos->id,
            'kamar_id' => $kamar->id,
            'status' => 'pending',
        ]);
        $bookingB = Booking::factory()->create([
            'user_id' => $tenantB->id,
            'kos_id' => $kos->id,
            'kamar_id' => $kamar->id,
            'status' => 'pending',
        ]);

        $this->actingAs($tenantA);

        $ids = Booking::query()->pluck('id')->all();
        $this->assertContains($bookingA->id, $ids);
        $this->assertNotContains($bookingB->id, $ids);

        $this->get(route('tenant.booking.show', $bookingB))->assertForbidden();
    }

    public function test_pencari_sees_own_booking_payment_without_penghuni_id(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'pencari']);
        $other = User::factory()->create(['role' => 'pencari']);

        $kos = Kos::factory()->create(['owner_id' => $owner->id, 'status' => 'active']);
        $kamar = Kamar::factory()->create(['kos_id' => $kos->id, 'status' => 'available']);

        $booking = Booking::factory()->create([
            'user_id' => $tenant->id,
            'kos_id' => $kos->id,
            'kamar_id' => $kamar->id,
            'status' => 'confirmed',
        ]);

        $payment = Pembayaran::factory()->create([
            'booking_id' => $booking->id,
            'tagihan_id' => null,
            'penghuni_id' => null,
            'amount' => 100000,
            'verification_status' => 'pending',
        ]);

        $this->actingAs($tenant);
        $this->assertTrue(Pembayaran::query()->whereKey($payment->id)->exists());

        $this->actingAs($other);
        $this->assertFalse(Pembayaran::query()->whereKey($payment->id)->exists());
    }

    public function test_technician_scope_only_shows_assigned_work_orders(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tech = User::factory()->create(['role' => 'technician']);
        $otherTech = User::factory()->create(['role' => 'technician']);
        $kos = Kos::factory()->create(['owner_id' => $owner->id, 'status' => 'active']);
        $kamar = Kamar::factory()->create(['kos_id' => $kos->id, 'status' => 'available']);

        $assigned = WorkOrder::create([
            'user_id' => $owner->id,
            'kos_id' => $kos->id,
            'kamar_id' => $kamar->id,
            'assigned_technician_id' => $tech->id,
            'category' => 'other',
            'description' => 'Assigned task',
            'priority' => WorkOrder::PRIORITY_NORMAL,
            'status' => WorkOrder::STATUS_ASSIGNED,
        ]);

        $unassigned = WorkOrder::create([
            'user_id' => $owner->id,
            'kos_id' => $kos->id,
            'kamar_id' => $kamar->id,
            'assigned_technician_id' => $otherTech->id,
            'category' => 'other',
            'description' => 'Other task',
            'priority' => WorkOrder::PRIORITY_NORMAL,
            'status' => WorkOrder::STATUS_ASSIGNED,
        ]);

        $this->actingAs($tech);

        $ids = WorkOrder::query()->pluck('id')->all();
        $this->assertContains($assigned->id, $ids);
        $this->assertNotContains($unassigned->id, $ids);
    }

    public function test_scope_can_be_disabled_by_config_kill_switch(): void
    {
        config()->set('roles.scope.enabled', false);

        $ownerA = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);
        $kosA = Kos::factory()->create(['owner_id' => $ownerA->id, 'status' => 'active']);
        $kosB = Kos::factory()->create(['owner_id' => $ownerB->id, 'status' => 'active']);
        $kamarA = Kamar::factory()->create(['kos_id' => $kosA->id]);
        $kamarB = Kamar::factory()->create(['kos_id' => $kosB->id]);

        $this->actingAs($ownerA);
        $ids = Kamar::query()->pluck('id')->all();

        $this->assertContains($kamarA->id, $ids);
        $this->assertContains($kamarB->id, $ids);
    }
}
