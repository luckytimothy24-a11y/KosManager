<?php

namespace App\Models;

use App\Traits\HasIntegerRupiah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvertisingOrder extends Model
{
    use HasFactory, HasIntegerRupiah;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_REFUNDED = 'refunded';

    protected $table = 'advertising_orders';

    protected $fillable = [
        'order_number',
        'campaign_id',
        'owner_id',
        'amount',
        'status',
        'paid_at',
        'paid_by',
        'refunded_at',
        'refunded_by',
        'refund_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_rp' => 'integer',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    /**
     * @var array<string, string>
     */
    protected array $rupiahColumns = [
        'amount' => 'amount_rp',
    ];

    public function getAmountAttribute($value): ?int
    {
        return $this->getRupiahValue('amount', $value);
    }

    public function setAmountAttribute($value): void
    {
        $this->setRupiahValue('amount', $value);
    }

    public function campaign()
    {
        return $this->belongsTo(AdvertisingCampaign::class, 'campaign_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }
}
