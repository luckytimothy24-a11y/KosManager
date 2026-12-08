<?php

namespace App\Console\Commands;

use App\Models\WorkOrder;
use App\Services\NotificationService;
use App\Support\NotificationType;
use Illuminate\Console\Command;

class EscalateWorkOrders extends Command
{
    protected $signature = 'workorder:escalate';

    protected $description = 'Eskalasi work order yang melewati SLA (due_at) dan belum selesai';

    public function handle(): int
    {
        $orders = WorkOrder::with(['kos', 'reporter'])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->whereNotIn('status', [WorkOrder::STATUS_RESOLVED, WorkOrder::STATUS_CLOSED])
            ->where(function ($q) {
                // belum pernah dieskalasi, atau terakhir > 24 jam lalu
                $q->whereNull('escalated_at')
                    ->orWhere('escalated_at', '<', now()->subDay());
            })
            ->get();

        $escalated = 0;

        foreach ($orders as $order) {
            $order->update([
                'escalated_at' => now(),
                'escalation_level' => (int) $order->escalation_level + 1,
            ]);

            $escalated++;

            // Notifikasi ke owner kos
            if ($order->kos && $order->kos->owner_id) {
                try {
                    NotificationService::create(
                        (int) $order->kos->owner_id,
                        NotificationType::WORK_ORDER,
                        'Work Order Eskalasi',
                        "Work order #{$order->id} ({$order->category}) melewati SLA dan dieskalasi (level {$order->escalation_level}).",
                        ['url' => route('owner.work-orders.show', $order), 'work_order_id' => $order->id],
                        "wo-escalate:{$order->id}:{$order->escalation_level}"
                    );
                } catch (\Exception $e) {
                    \Log::warning("Work order escalate notification failed for #{$order->id}: ".$e->getMessage());
                }
            }

            // Notifikasi ke teknisi jika sudah ditugaskan
            if ($order->assigned_technician_id) {
                try {
                    NotificationService::create(
                        (int) $order->assigned_technician_id,
                        NotificationType::WORK_ORDER,
                        'Work Order Eskalasi',
                        "Work order #{$order->id} ({$order->category}) melewati SLA. Segera tindak lanjuti.",
                        ['url' => route('technician.work-orders.show', $order), 'work_order_id' => $order->id],
                        "wo-escalate-tech:{$order->id}:{$order->escalation_level}"
                    );
                } catch (\Exception $e) {
                    \Log::warning("Work order escalate tech notification failed for #{$order->id}: ".$e->getMessage());
                }
            }
        }

        $this->info("{$escalated} work order dieskalasi.");

        return self::SUCCESS;
    }
}
