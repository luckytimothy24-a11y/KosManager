<?php

namespace Tests\Feature\Rbac;

use App\Models\CheckIn;
use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CheckInPolicyScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/__test/check-in-policy/{checkIn}', function (CheckIn $checkIn) {
            Gate::authorize('view', $checkIn);

            return response('ok');
        })->name('test.check-in-policy');

        // Route didaftarkan setelah aplikasi boot; segarkan name lookup agar route() menemukannya.
        $this->app['router']->getRoutes()->refreshNameLookups();
    }

    public function test_admin_cannot_view_foreign_check_in(): void
    {
        [$admin, $foreignCheckIn] = $this->makeForeignCheckIn('admin');

        $this->actingAs($admin)
            ->get(route('test.check-in-policy', $foreignCheckIn->id))
            ->assertForbidden();
    }

    public function test_owner_cannot_view_foreign_check_in(): void
    {
        [$owner, $foreignCheckIn] = $this->makeForeignCheckIn('owner');

        $this->actingAs($owner)
            ->get(route('test.check-in-policy', $foreignCheckIn->id))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: CheckIn}
     */
    private function makeForeignCheckIn(string $role): array
    {
        $ownerA = User::factory()->create(['role' => 'owner']);
        $ownerB = User::factory()->create(['role' => 'owner']);

        $kosA = Kos::factory()->create(['owner_id' => $ownerA->id, 'status' => 'active']);
        $kosB = Kos::factory()->create(['owner_id' => $ownerB->id, 'status' => 'active']);

        $kamarB = Kamar::factory()->create(['kos_id' => $kosB->id, 'status' => 'occupied']);

        $penghuniB = Penghuni::factory()->create([
            'kos_id' => $kosB->id,
            'kamar_id' => $kamarB->id,
            'status' => 'active',
        ]);

        $checkIn = CheckIn::create([
            'penghuni_id' => $penghuniB->id,
            'kamar_id' => $kamarB->id,
            'check_in_date' => now()->toDateString(),
            'check_in_time' => now(),
            'officer_id' => $ownerB->id,
        ]);

        if ($role === 'admin') {
            $admin = User::factory()->create(['role' => 'admin']);
            $admin->assignedKos()->attach($kosA->id);

            return [$admin, $checkIn];
        }

        return [$ownerA, $checkIn];
    }
}
