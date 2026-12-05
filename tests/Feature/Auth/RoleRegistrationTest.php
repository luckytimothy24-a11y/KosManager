<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\OwnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Calon Pengguna',
            'email' => 'calon@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_registration_requires_explicit_role(): void
    {
        $response = $this->post('/register', $this->payload());

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'calon@example.com']);
        $this->assertGuest();
    }

    public function test_registration_rejects_internal_roles(): void
    {
        foreach (['admin', 'super_admin', 'technician'] as $role) {
            $response = $this->post('/register', $this->payload([
                'email' => $role.'@example.com',
                'role' => $role,
            ]));

            $response->assertSessionHasErrors('role');
            $this->assertDatabaseMissing('users', ['email' => $role.'@example.com']);
        }
    }

    public function test_pencari_registration_redirects_to_dashboard_without_owner_profile(): void
    {
        $response = $this->post('/register', $this->payload([
            'role' => UserRole::PENCARI->value,
        ]));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'calon@example.com')->firstOrFail();
        $this->assertSame(UserRole::PENCARI->value, $user->role);
        $this->assertDatabaseMissing('owner_profiles', ['user_id' => $user->id]);
    }

    public function test_owner_registration_creates_pending_profile_and_redirects_to_verification(): void
    {
        $response = $this->post('/register', $this->payload([
            'role' => UserRole::OWNER->value,
        ]));

        $response->assertRedirect(route('owner.verification.show'));
        $this->assertAuthenticated();

        $user = User::where('email', 'calon@example.com')->firstOrFail();
        $this->assertSame(UserRole::OWNER->value, $user->role);

        $profile = OwnerProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(OwnerProfile::STATUS_PENDING, $profile->verification_status);
        $this->assertNull($profile->verified_at);
        $this->assertFalse($user->canPublishKos());
    }

    public function test_registration_page_exposes_both_public_roles(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Pencari Kos')
            ->assertSee('Owner');
    }
}
