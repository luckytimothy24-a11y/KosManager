<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\OwnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $admin;

    private User $owner;

    private User $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->owner = User::factory()->create(['role' => 'owner']);
        $this->tenant = User::factory()->create(['role' => 'pencari']);
    }

    private function pendingProfile(array $attributes = []): OwnerProfile
    {
        return OwnerProfile::factory()->create(array_merge([
            'user_id' => $this->owner->id,
            'verification_status' => OwnerProfile::STATUS_PENDING,
        ], $attributes));
    }

    /**
     * GD tidak selalu tersedia di lingkungan test; gunakan PNG 1x1 asli
     * agar SafeImage tetap dapat memvalidasi MIME dan dimensi file.
     */
    private function fakeKtp(string $name = 'ktp.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_owner_can_open_verification_page(): void
    {
        $this->actingAs($this->owner)
            ->get(route('owner.verification.show'))
            ->assertOk()
            ->assertSee('Verifikasi Owner');

        $this->assertDatabaseHas('owner_profiles', [
            'user_id' => $this->owner->id,
            'verification_status' => OwnerProfile::STATUS_PENDING,
        ]);
    }

    public function test_only_owner_can_open_verification_page(): void
    {
        $this->actingAs($this->tenant)
            ->get(route('owner.verification.show'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('owner.verification.show'))
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->get(route('owner.verification.show'))
            ->assertForbidden();
    }

    public function test_owner_can_submit_identity_with_private_ktp_upload(): void
    {
        Storage::fake('private');

        $profile = $this->pendingProfile();

        $response = $this->actingAs($this->owner)->put(route('owner.verification.update'), [
            'id_card_number' => '1234567890123456',
            'id_card_image' => $this->fakeKtp(),
        ]);

        $response->assertRedirect(route('owner.verification.show'));
        $response->assertSessionHas('success');

        $profile->refresh();
        $this->assertSame(OwnerProfile::STATUS_PENDING, $profile->verification_status);
        $this->assertSame('1234567890123456', $profile->id_card_number);
        $this->assertNotNull($profile->id_card_image);
        Storage::disk('private')->assertExists($profile->id_card_image);

        $this->assertTrue(
            AuditLog::where('action', 'Update')
                ->where('module', 'Verifikasi Owner')
                ->where('user_id', $this->owner->id)
                ->exists()
        );
    }

    public function test_first_submission_requires_ktp_image(): void
    {
        $this->pendingProfile();

        $response = $this->actingAs($this->owner)->put(route('owner.verification.update'), [
            'id_card_number' => '1234567890123456',
        ]);

        $response->assertSessionHasErrors('id_card_image');
        $this->assertDatabaseHas('owner_profiles', [
            'user_id' => $this->owner->id,
            'id_card_image' => null,
        ]);
    }

    public function test_rejected_owner_resubmission_returns_to_pending(): void
    {
        Storage::fake('private');

        $this->pendingProfile([
            'verification_status' => OwnerProfile::STATUS_REJECTED,
            'rejection_reason' => 'Foto KTP tidak terbaca',
            'id_card_image' => 'owner-ktp/old.jpg',
        ]);

        $response = $this->actingAs($this->owner)->put(route('owner.verification.update'), [
            'id_card_number' => '9876543210987654',
            'id_card_image' => $this->fakeKtp('ktp-baru.png'),
        ]);

        $response->assertRedirect(route('owner.verification.show'));

        $profile = OwnerProfile::where('user_id', $this->owner->id)->firstOrFail();
        $this->assertSame(OwnerProfile::STATUS_PENDING, $profile->verification_status);
        $this->assertNull($profile->rejection_reason);
        $this->assertNull($profile->verified_at);
        $this->assertNull($profile->verified_by);
        $this->assertNotSame('owner-ktp/old.jpg', $profile->id_card_image);
        Storage::disk('private')->assertExists($profile->id_card_image);
        Storage::disk('private')->assertMissing('owner-ktp/old.jpg');
    }

    public function test_verified_owner_cannot_change_identity_data(): void
    {
        Storage::fake('private');

        $profile = $this->pendingProfile([
            'verification_status' => OwnerProfile::STATUS_VERIFIED,
            'verified_at' => now(),
            'id_card_image' => 'owner-ktp/verified.jpg',
        ]);
        Storage::disk('private')->put('owner-ktp/verified.jpg', 'ktp');

        $response = $this->actingAs($this->owner)->put(route('owner.verification.update'), [
            'id_card_number' => '1111222233334444',
        ]);

        $response->assertRedirect(route('owner.verification.show'));
        $response->assertSessionHas('info');

        $profile->refresh();
        $this->assertSame(OwnerProfile::STATUS_VERIFIED, $profile->verification_status);
        $this->assertSame('owner-ktp/verified.jpg', $profile->id_card_image);
        $this->assertNotSame('1111222233334444', $profile->id_card_number);
    }

    public function test_owner_can_download_own_ktp_from_private_disk(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('owner-ktp/ktp.jpg', 'private-ktp');

        $this->pendingProfile(['id_card_image' => 'owner-ktp/ktp.jpg']);

        $this->actingAs($this->owner)
            ->get(route('owner.verification.id-card'))
            ->assertOk();
    }

    public function test_super_admin_owner_detail_renders_pending_verification_state(): void
    {
        $this->pendingProfile([
            'id_card_number' => '1234567890123456',
            'id_card_image' => 'owner-ktp/ktp.jpg',
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.owners.show', $this->owner))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('3456')
            ->assertSee('Setujui Verifikasi');
    }

    public function test_super_admin_can_approve_owner_verification(): void
    {
        $profile = $this->pendingProfile([
            'id_card_number' => '1234567890123456',
            'id_card_image' => 'owner-ktp/ktp.jpg',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.owners.verification.approve', $this->owner));

        $response->assertRedirect(route('super-admin.owners.show', $this->owner));

        $profile->refresh();
        $this->assertSame(OwnerProfile::STATUS_VERIFIED, $profile->verification_status);
        $this->assertSame($this->superAdmin->id, $profile->verified_by);
        $this->assertNotNull($profile->verified_at);
        $this->assertTrue($this->owner->fresh()->canPublishKos());

        $this->assertTrue(
            AuditLog::where('action', 'Approve')
                ->where('module', 'Verifikasi Owner')
                ->where('user_id', $this->superAdmin->id)
                ->exists()
        );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->owner->id,
            'type' => 'owner_verification',
        ]);
    }

    public function test_super_admin_cannot_approve_incomplete_verification(): void
    {
        $profile = $this->pendingProfile([
            'id_card_number' => null,
            'id_card_image' => null,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.owners.verification.approve', $this->owner));

        $response->assertSessionHas('error');
        $this->assertSame(OwnerProfile::STATUS_PENDING, $profile->fresh()->verification_status);
    }

    public function test_super_admin_can_reject_owner_verification_with_reason(): void
    {
        $profile = $this->pendingProfile();

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.owners.verification.reject', $this->owner), [
                'reason' => 'Foto KTP buram dan tidak sesuai.',
            ]);

        $response->assertRedirect(route('super-admin.owners.show', $this->owner));

        $profile->refresh();
        $this->assertSame(OwnerProfile::STATUS_REJECTED, $profile->verification_status);
        $this->assertSame('Foto KTP buram dan tidak sesuai.', $profile->rejection_reason);
        $this->assertNull($profile->verified_at);
        $this->assertNull($profile->verified_by);
        $this->assertFalse($this->owner->fresh()->canPublishKos());

        $this->assertTrue(
            AuditLog::where('action', 'Reject')
                ->where('module', 'Verifikasi Owner')
                ->where('user_id', $this->superAdmin->id)
                ->exists()
        );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->owner->id,
            'type' => 'owner_verification',
        ]);
    }

    public function test_reject_requires_a_reason(): void
    {
        $profile = $this->pendingProfile();

        $response = $this->actingAs($this->superAdmin)
            ->post(route('super-admin.owners.verification.reject', $this->owner), [
                'reason' => '',
            ]);

        $response->assertSessionHasErrors('reason');
        $this->assertSame(OwnerProfile::STATUS_PENDING, $profile->fresh()->verification_status);
    }

    public function test_admin_cannot_verify_owner(): void
    {
        $this->pendingProfile();

        $this->actingAs($this->admin)
            ->post(route('super-admin.owners.verification.approve', $this->owner))
            ->assertForbidden();

        $this->assertSame(
            OwnerProfile::STATUS_PENDING,
            OwnerProfile::where('user_id', $this->owner->id)->firstOrFail()->verification_status
        );
    }

    public function test_super_admin_can_download_owner_ktp_but_other_roles_cannot(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('owner-ktp/ktp.jpg', 'private-ktp');

        $this->pendingProfile(['id_card_image' => 'owner-ktp/ktp.jpg']);

        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.owners.verification.id-card', $this->owner))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('super-admin.owners.verification.id-card', $this->owner))
            ->assertForbidden();
    }

    public function test_missing_ktp_file_returns_not_found(): void
    {
        $this->pendingProfile(['id_card_image' => 'owner-ktp/missing.jpg']);

        $this->actingAs($this->superAdmin)
            ->get(route('super-admin.owners.verification.id-card', $this->owner))
            ->assertNotFound();
    }
}
