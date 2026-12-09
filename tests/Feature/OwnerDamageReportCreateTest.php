<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerDamageReportCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_create_page_eager_loads_kamar_kos_relation(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $kos = Kos::factory()->create(['owner_id' => $owner->id]);
        Kamar::factory()->create(['kos_id' => $kos->id]);

        $response = $this->actingAs($owner)->get(route('owner.damage-reports.create'));

        $response->assertOk();

        $kamarList = $response->viewData('kamarList');

        $this->assertNotEmpty($kamarList);
        foreach ($kamarList as $kamar) {
            $this->assertTrue($kamar->relationLoaded('kos'), 'Relasi kamar.kos harus eager-loaded.');
        }
    }
}
