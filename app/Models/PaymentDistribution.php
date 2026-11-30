<?php

namespace App\Models;

use App\Traits\HasIntegerRupiah;
use Illuminate\Database\Eloquent\Model;

/**
 * Distribusi pembayaran booking → hak Owner.
 *
 * Terpisah dari:
 * - pembayarans.verification_status (payment verification)
 * - bookings.status (booking confirmation)
 *
 * platform_fee = 0 bila tidak ada business rule fee existing.
 */
class PaymentDistribution extends Model
{
    use HasIntegerRupiah;

    public const STATUS_PENDING = 'pending';

    public const STATUS_READY = 'ready';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'pembayaran_id',
        'booking_id',
        'owner_id',
        'gross_amount',
        'platform_fee',
        'owner_amount',
        'status',
        'processed_at',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'owner_amount' => 'decimal:2',
        'gross_amount_rp' => 'integer',
        'platform_fee_rp' => 'integer',
        'owner_amount_rp' => 'integer',
        'processed_at' => 'datetime',
    ];

    /**
     * @var array<string, string>
     */
    protected array $rupiahColumns = [
        'gross_amount' => 'gross_amount_rp',
        'platform_fee' => 'platform_fee_rp',
        'owner_amount' => 'owner_amount_rp',
    ];

    public function getGrossAmountAttribute($value): ?int
    {
        return $this->getRupiahValue('gross_amount', $value);
    }

    public function setGrossAmountAttribute($value): void
    {
        $this->setRupiahValue('gross_amount', $value);
    }

    public function getPlatformFeeAttribute($value): ?int
    {
        return $this->getRupiahValue('platform_fee', $value);
    }

    public function setPlatformFeeAttribute($value): void
    {
        $this->setRupiahValue('platform_fee', $value);
    }

    public function getOwnerAmountAttribute($value): ?int
    {
        return $this->getRupiahValue('owner_amount', $value);
    }

    public function setOwnerAmountAttribute($value): void
    {
        $this->setRupiahValue('owner_amount', $value);
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(OwnerBankAccount::class, 'owner_id', 'owner_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isReady(): bool
    {
        return $this->status === self::STATUS_READY;
    }

    public function isProcessed(): bool
    {
        return $this->status === self::STATUS_PROCESSED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /**
     * Status yang masih "aktif" (belum selesai) untuk cek double payout.
     */
    public static function activeStatuses(): array
    {
        return [self::STATUS_PENDING, self::STATUS_READY, self::STATUS_PROCESSED];
    }
}
