<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kos;
use App\Models\OwnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerPublishGateTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function ownerWithProfile(string $status = OwnerProfile::STATUS_PENDING): User
    {
        $owner = User::factory()->create(['role' => 'owner']);

        OwnerProfile::factory()->create([
            'user_id' => $owner->id,
            'verification_status' => $status,
        ]);

        return $owner;
    }

    private function kosPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kos Baru Owner',
            'address' => 'Jl. Verifikasi No. 1',
            'phone' => '081234567890',
            'status' => 'active',
        ], $overrides);
    }

    public function test_unverified_owner_created_kos_is_forced_to_draft(): void
    {
        $owner = $this->ownerWithProfile();

        $response = $this->actingAs($owner)
            ->post(route('owner.kos.store'), $this->kosPayload());

        $response->assertRedirect(route('owner.kos.index'));
        $response->assertSessionHas('warning');

        $this->assertDatabaseHas('kos', [
            'owner_id' => $owner->id,
            'name' => 'Kos Baru Owner',
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);
    }

    public function test_verified_owner_created_kos_still_waits_for_moderation(): void
    {
        $owner = $this->ownerWithProfile(OwnerProfile::STATUS_VERIFIED);

        $this->actingAs($owner)
            ->post(route('owner.kos.store'), $this->kosPayload())
            ->assertRedirect(route('owner.kos.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kos', [
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);
    }

    public function test_unverified_owner_cannot_activate_existing_draft(): void
    {
        $owner = $this->ownerWithProfile();
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);

        $response = $this->actingAs($owner)->put(route('owner.kos.update', $kos), $this->kosPayload([
            'name' => 'Kos Tetap Draft',
        ]));

        $response->assertRedirect(route('owner.kos.index'));
        $response->assertSessionHas('warning');

        $this->assertDatabaseHas('kos', [
            'id' => $kos->id,
            'name' => 'Kos Tetap Draft',
            'status' => 'inactive',
        ]);
    }

    public function test_verified_owner_can_activate_approved_kos(): void
    {
        $owner = $this->ownerWithProfile(OwnerProfile::STATUS_VERIFIED);
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'approved',
        ]);

        $this->actingAs($owner)
            ->put(route('owner.kos.update', $kos), $this->kosPayload())
            ->assertRedirect(route('owner.kos.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kos', ['id' => $kos->id, 'status' => 'active']);
    }

    public function test_owner_without_profile_keeps_legacy_publish_compatibility(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => null,
        ]);

        $this->assertTrue($owner->canPublishKos());

        $this->actingAs($owner)
            ->put(route('owner.kos.update', $kos), $this->kosPayload())
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kos', ['id' => $kos->id, 'status' => 'active']);
    }

    public function test_super_admin_can_create_kos_for_verified_owner_as_approved(): void
    {
        $owner = $this->ownerWithProfile(OwnerProfile::STATUS_VERIFIED);

        $this->actingAs($this->superAdmin)
            ->post(route('owner.kos.store'), $this->kosPayload([
                'owner_id' => $owner->id,
                'name' => 'Kos Operator Approved',
            ]))
            ->assertRedirect(route('owner.kos.index'));

        $this->assertDatabaseHas('kos', [
            'owner_id' => $owner->id,
            'name' => 'Kos Operator Approved',
            'status' => 'active',
            'moderation_status' => 'approved',
        ]);
    }

    public function test_super_admin_created_kos_for_unverified_owner_stays_pending(): void
    {
        $owner = $this->ownerWithProfile();

        $this->actingAs($this->superAdmin)
            ->post(route('owner.kos.store'), $this->kosPayload([
                'owner_id' => $owner->id,
                'name' => 'Kos Operator Pending',
            ]))
            ->assertRedirect(route('owner.kos.index'));

        $this->assertDatabaseHas('kos', [
            'owner_id' => $owner->id,
            'name' => 'Kos Operator Pending',
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);
    }

    public function test_moderation_approval_is_blocked_for_unverified_owner(): void
    {
        $owner = $this->ownerWithProfile();
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.moderation.kos.approve', $kos));

        $response->assertSessionHas('error');

        $this->assertDatabaseHas('kos', [
            'id' => $kos->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);
    }

    public function test_moderation_approval_still_works_for_legacy_owner_without_profile(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.moderation.kos.approve', $kos))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kos', [
            'id' => $kos->id,
            'status' => 'active',
            'moderation_status' => 'approved',
        ]);
    }

    public function test_break_glass_requires_a_reason(): void
    {
        $owner = $this->ownerWithProfile();
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.moderation.kos.break-glass-approve', $kos), [
                'reason' => 'pendek',
            ]);

        $response->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('kos', [
            'id' => $kos->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);
    }

    public function test_super_admin_break_glass_publishes_and_audits(): void
    {
        $owner = $this->ownerWithProfile();
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);

        $reason = 'Owner sedang menyelesaikan verifikasi, kos sudah dicek manual.';

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.moderation.kos.break-glass-approve', $kos), [
                'reason' => $reason,
            ]);

        $response->assertRedirect(route('super-admin.moderation.kos'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('kos', [
            'id' => $kos->id,
            'status' => 'active',
            'moderation_status' => 'approved',
        ]);

        $log = AuditLog::where('action', 'BreakGlass')
            ->where('module', 'Moderation')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($this->superAdmin->id, $log->user_id);
        $this->assertSame($kos->id, $log->timestamp_data['kos_id']);
        $this->assertSame($owner->id, $log->timestamp_data['owner_id']);
        $this->assertSame($reason, $log->timestamp_data['reason']);
        $this->assertSame(OwnerProfile::STATUS_PENDING, $log->timestamp_data['owner_verification_status']);
    }

    public function test_break_glass_is_not_needed_for_verified_owner(): void
    {
        $owner = $this->ownerWithProfile(OwnerProfile::STATUS_VERIFIED);
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.moderation.kos.break-glass-approve', $kos), [
                'reason' => 'Alasan yang seharusnya tidak diperlukan.',
            ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('kos', [
            'id' => $kos->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);
    }

    public function test_admin_cannot_use_break_glass(): void
    {
        $owner = $this->ownerWithProfile();
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post(route('super-admin.moderation.kos.break-glass-approve', $kos), [
                'reason' => 'Admin mencoba melakukan break-glass.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('kos', [
            'id' => $kos->id,
            'status' => 'inactive',
            'moderation_status' => 'pending',
        ]);
    }
}
