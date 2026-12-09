<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\Kos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kos yang tidak tayang (draft/nonaktif) tidak boleh muncul sebagai tautan
 * di halaman favorit pencari, karena halaman detailnya memang 404.
 */
class TenantFavoriteVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_unpublished_favorite_is_hidden_from_favorites_page(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'pencari']);
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Kos Tidak Tayang',
            'status' => 'inactive',
        ]);

        Favorite::create(['user_id' => $tenant->id, 'kos_id' => $kos->id]);

        $response = $this->actingAs($tenant)->get(route('tenant.favorites.index'));

        $response->assertOk();
        $response->assertDontSee('Kos Tidak Tayang');
        $response->assertDontSee(route('tenant.kos.show', $kos));
        $response->assertSee('Belum Ada Kos Favorit');
    }

    public function test_published_favorite_is_still_visible_and_linked(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'pencari']);
        $kos = Kos::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Kos Tayang',
            'status' => 'active',
        ]);

        Favorite::create(['user_id' => $tenant->id, 'kos_id' => $kos->id]);

        $response = $this->actingAs($tenant)->get(route('tenant.favorites.index'));

        $response->assertOk();
        $response->assertSee('Kos Tayang');
        $response->assertSee(route('tenant.kos.show', $kos));
        $response->assertDontSee('Belum Ada Kos Favorit');
    }
}
