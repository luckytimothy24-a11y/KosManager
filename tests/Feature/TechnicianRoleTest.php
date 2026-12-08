<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Kamar;
use App\Models\Kos;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TechnicianRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_role_exists_in_database_enum(): void
    {
        $this->assertContains('technician', $this->enumValues('users', 'role'));
    }

    public function test_user_role_enum_includes_technician(): void
    {
        $this->assertContains(UserRole::TECHNICIAN, UserRole::cases());
        $this->assertSame('technician', UserRole::TECHNICIAN->value);
        $this->assertSame('Teknisi', UserRole::TECHNICIAN->label());
        $this->assertContains('technician', UserRole::values());
    }

    public function test_is_technician_helper(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);
        $other = User::factory()->create(['role' => 'pencari']);

        $this->assertTrue($technician->isTechnician());
        $this->assertFalse($other->isTechnician());
    }

    public function test_technician_is_not_internal_or_system_level(): void
    {
        $this->assertFalse(UserRole::TECHNICIAN->isSystemLevel());
        $this->assertNotContains('technician', config('roles.internal'));
        $this->assertContains('technician', config('roles.canonical'));
    }

    public function test_roles_config_loads_mapping(): void
    {
        $this->assertSame('pencari', config('roles.legacy_map.tenant'));
        $this->assertSame('pencari', config('roles.aliases.tenant'));
    }

    public function test_tenant_is_still_not_a_database_role(): void
    {
        $this->assertNotContains('tenant', $this->enumValues('users', 'role'));
        $this->assertNull(UserRole::tryFrom('tenant'));
    }

    public function test_technician_dashboard_redirects_to_work_order_queue(): void
    {
        $technician = User::factory()->create(['role' => 'technician', 'is_active' => true]);

        $this->actingAs($technician)
            ->get(route('dashboard'))
            ->assertRedirect(route('technician.work-orders.index'));
    }

    public function test_technician_navigation_does_not_fall_back_to_admin_menus(): void
    {
        $technician = User::factory()->create(['role' => 'technician', 'is_active' => true]);

        $response = $this->actingAs($technician)->get(route('technician.work-orders.index'));

        $response->assertOk();
        $response->assertSee('Work Order');
        $response->assertDontSee('Pengelola Owner');
        $response->assertDontSee('Audit Pesan');
        $response->assertDontSee(route('admin.kos.index'), false);
        $response->assertDontSee(route('admin.booking.index'), false);
    }

    public function test_technician_work_order_list_links_to_technician_show_route(): void
    {
        $technician = User::factory()->create(['role' => 'technician', 'is_active' => true]);
        $owner = User::factory()->create(['role' => 'owner']);
        $kos = Kos::factory()->create(['owner_id' => $owner->id]);
        $kamar = Kamar::factory()->create(['kos_id' => $kos->id]);
        $tenant = User::factory()->create(['role' => 'pencari']);

        $order = WorkOrder::factory()->create([
            'user_id' => $tenant->id,
            'kos_id' => $kos->id,
            'kamar_id' => $kamar->id,
            'assigned_technician_id' => $technician->id,
            'status' => WorkOrder::STATUS_ASSIGNED,
        ]);

        $response = $this->actingAs($technician)->get(route('technician.work-orders.index'));

        $response->assertOk();
        $response->assertSee(route('technician.work-orders.show', $order), false);
        $response->assertDontSee(route('owner.work-orders.show', $order), false);
    }

    /** @return array<int, string> */
    private function enumValues(string $table, string $column): array
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $sql = (string) DB::table('sqlite_master')
                ->where('type', 'table')
                ->where('name', $table)
                ->value('sql');

            if (preg_match('/"'.preg_quote($column, '/').'"\s+in\s*\(([^)]*)\)/i', $sql, $matches)) {
                preg_match_all("/'([^']+)'/", $matches[1], $values);

                return $values[1];
            }

            return [];
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $row = DB::selectOne("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
            $type = (string) ($row->Type ?? '');
            if (preg_match('/^enum\((.*)\)$/i', $type, $matches)) {
                preg_match_all("/'([^']+)'/", $matches[1], $values);

                return $values[1];
            }

            return [];
        }

        $this->fail("Unsupported database driver: {$driver}");
    }
}
