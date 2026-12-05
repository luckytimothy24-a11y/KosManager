<?php

namespace Database\Factories;

use App\Models\OwnerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OwnerProfile>
 */
class OwnerProfileFactory extends Factory
{
    protected $model = OwnerProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'owner']),
            'verification_status' => OwnerProfile::STATUS_PENDING,
            'id_card_number' => fake()->numerify('################'),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn () => [
            'verification_status' => OwnerProfile::STATUS_VERIFIED,
            'rejection_reason' => null,
            'verified_at' => now(),
        ]);
    }

    public function rejected(string $reason = 'Data tidak sesuai'): static
    {
        return $this->state(fn () => [
            'verification_status' => OwnerProfile::STATUS_REJECTED,
            'rejection_reason' => $reason,
            'verified_at' => null,
            'verified_by' => null,
        ]);
    }
}
