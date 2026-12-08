<?php

namespace App\Models;

use App\Traits\HasRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrder extends Model
{
    use HasFactory, HasRoleScope, SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_URGENT = 'urgent';

    protected $fillable = [
        'user_id',
        'kos_id',
        'kamar_id',
        'assigned_technician_id',
        'legacy_damage_report_id',
        'legacy_dispute_id',
        'category',
        'description',
        'priority',
        'status',
        'resolution',
        'resolved_at',
        'due_at',
        'escalated_at',
        'escalation_level',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'due_at' => 'datetime',
        'escalated_at' => 'datetime',
        'escalation_level' => 'integer',
    ];

    /**
     * Jam SLA berdasarkan prioritas.
     */
    public static function slaHoursFor(string $priority): int
    {
        return match ($priority) {
            self::PRIORITY_URGENT => 8,
            self::PRIORITY_HIGH => 24,
            self::PRIORITY_LOW => 72,
            default => 48,
        };
    }

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && $this->due_at->isPast()
            && ! in_array($this->status, [self::STATUS_RESOLVED, self::STATUS_CLOSED], true);
    }

    public function isEscalated(): bool
    {
        return $this->escalated_at !== null;
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kos()
    {
        return $this->belongsTo(Kos::class)->withoutGlobalScope('role');
    }

    public function kamar()
    {
        return $this->belongsTo(Kamar::class)->withoutGlobalScope('role');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'assigned_technician_id');
    }

    public function legacyDamageReport()
    {
        return $this->belongsTo(DamageReport::class, 'legacy_damage_report_id');
    }

    public function legacyDispute()
    {
        return $this->belongsTo(Dispute::class, 'legacy_dispute_id');
    }

    /**
     * Prefix route work order yang dapat diakses user sesuai rolenya.
     *
     * Teknisi tidak boleh diarahkan ke route owner/admin karena middleware
     * role akan menolaknya dengan 403.
     */
    public static function routePrefixFor(User $user): string
    {
        return match (true) {
            $user->isTechnician() => 'technician',
            $user->isAdmin() => 'admin',
            $user->isPencari() => 'tenant',
            default => 'owner',
        };
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->assigned_technician_id === $user->id;
    }

    public function isResolved(): bool
    {
        return in_array($this->status, [self::STATUS_RESOLVED, self::STATUS_CLOSED], true);
    }
}
