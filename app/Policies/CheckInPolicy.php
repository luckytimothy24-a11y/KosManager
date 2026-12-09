<?php

namespace App\Policies;

use App\Models\CheckIn;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CheckInPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isOwner();
    }

    public function view(User $user, CheckIn $checkIn): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Relasi kamar dapat tersembunyi oleh global role scope untuk data
        // lintas tenant. Perlakukan sebagai tidak berhak (403), bukan error 500.
        $kamar = $checkIn->kamar;
        if (! $kamar) {
            return false;
        }

        if ($user->isAdmin() && $user->canAccessKos((int) $kamar->kos_id)) {
            return true;
        }

        if ((int) ($kamar->kos?->owner_id ?? 0) === (int) $user->id) {
            return true;
        }

        return (int) ($checkIn->penghuni?->user_id ?? 0) === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin() || $user->isOwner();
    }
}
