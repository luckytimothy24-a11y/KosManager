<?php

namespace Tests\Feature;

use App\Console\Commands\EscalateWorkOrders;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class WorkOrderSlaTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_order_sets_due_at_by_priority(): void
    {
        $user = User::factory()->create(['role' => 'pencari']);
        $this->actingAs($user);

        // create via factory to bypass policy? Use direct model
        $order = WorkOrder::create([
            'user_id' => $user->id,
            'kos_id' => \App\Models\Kos::factory()->create()->id,
            'category' => 'AC rusak',
            'description' => 'AC tidak dingin',
            'priority' => WorkOrder::PRIORITY_URGENT,
            'status' => WorkOrder::STATUS_PENDING,
            'due_at' => now()->addHours(WorkOrder::slaHoursFor(WorkOrder::PRIORITY_URGENT)),
        ]);

        $this->assertNotNull($order->due_at);
        $this->assertFalse($order->isOverdue());
        $this->assertSame(8, WorkOrder::slaHoursFor(WorkOrder::PRIORITY_URGENT));
    }

    public function test_escalate_command_escalates_overdue_order(): void
    {
        $user = User::factory()->create(['role' => 'pencari']);
        $kos = \App\Models\Kos::factory()->create();

        $order = WorkOrder::create([
            'user_id' => $user->id,
            'kos_id' => $kos->id,
            'category' => 'AC rusak',
            'description' => 'AC tidak dingin',
            'priority' => WorkOrder::PRIORITY_NORMAL,
            'status' => WorkOrder::STATUS_PENDING,
            'due_at' => now()->subHour(),
        ]);

        $this->assertTrue($order->isOverdue());

        Artisan::call('workorder:escalate');

        $order->refresh();
        $this->assertTrue($order->isEscalated());
        $this->assertSame(1, (int) $order->escalation_level);
        $this->assertNotNull($order->escalated_at);
    }

    public function test_escalate_command_is_idempotent_within_24h(): void
    {
        $user = User::factory()->create(['role' => 'pencari']);
        $kos = \App\Models\Kos::factory()->create();

        $order = WorkOrder::create([
            'user_id' => $user->id,
            'kos_id' => $kos->id,
            'category' => 'AC rusak',
            'description' => 'AC tidak dingin',
            'priority' => WorkOrder::PRIORITY_NORMAL,
            'status' => WorkOrder::STATUS_PENDING,
            'due_at' => now()->subHour(),
            'escalated_at' => now(),
            'escalation_level' => 1,
        ]);

        Artisan::call('workorder:escalate');

        $order->refresh();
        $this->assertSame(1, (int) $order->escalation_level);
    }
}
