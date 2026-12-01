<?php

namespace App\Models;

use App\Traits\HasIntegerRupiah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Payout/Settlement ke Pemilik Kos Asli.
 *
 * Alur: Owner menghitung kewajiban → transfer manual di luar aplikasi →
 * upload bukti (transferred) → Super Admin verifikasi (verified/rejected).
 * rejected → Owner resubmit record yang SAMA (bukan payout baru).
 *
 * TERPISAH dari PaymentDistribution (distribusi booking → hak role Owner).
 *
 * platform_fee MVP selalu 0 — tidak editable Owner, tidak dari request.
 * amount = hak Pemilik Kos Asli = gross_amount - platform_fee.
 * Nominal dihitung SERVER-SIDE — jangan pernah mass-assign dari request.
 */
class Payout extends Model
{
    use HasFactory, HasIntegerRupiah;

    public const STATUS_PENDING = 'pending';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'payout_number',
        'kos_id',
        'owner_id',
        'property_owner_id',
        'recipient_bank_account_id',
        'recipient_bank_name',
        'recipient_account_number',
        'recipient_account_holder_name',
        'gross_amount',
        'platform_fee',
        'commission_total',
        'penalty_excluded_total',
        'amount',
        'period_start',
        'period_end',
        'status',
        'transferred_at',
        'verified_at',
        'verified_by',
        'proof_path',
        'notes',
    ];

    protected $casts = [
        'gross_amount' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'commission_total' => 'decimal:2',
        'penalty_excluded_total' => 'decimal:2',
        'amount' => 'decimal:2',
        'gross_amount_rp' => 'integer',
        'platform_fee_rp' => 'integer',
        'commission_total_rp' => 'integer',
        'penalty_excluded_total_rp' => 'integer',
        'amount_rp' => 'integer',
        'period_start' => 'date',
        'period_end' => 'date',
        'transferred_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    /**
     * @var array<string, string>
     */
    protected array $rupiahColumns = [
        'gross_amount' => 'gross_amount_rp',
        'platform_fee' => 'platform_fee_rp',
        'commission_total' => 'commission_total_rp',
        'penalty_excluded_total' => 'penalty_excluded_total_rp',
        'amount' => 'amount_rp',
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

    public function getCommissionTotalAttribute($value): ?int
    {
        return $this->getRupiahValue('commission_total', $value);
    }

    public function setCommissionTotalAttribute($value): void
    {
        $this->setRupiahValue('commission_total', $value);
    }

    public function getPenaltyExcludedTotalAttribute($value): ?int
    {
        return $this->getRupiahValue('penalty_excluded_total', $value);
    }

    public function setPenaltyExcludedTotalAttribute($value): void
    {
        $this->setRupiahValue('penalty_excluded_total', $value);
    }

    public function getAmountAttribute($value): ?int
    {
        return $this->getRupiahValue('amount', $value);
    }

    public function setAmountAttribute($value): void
    {
        $this->setRupiahValue('amount', $value);
    }

    public function kos()
    {
        return $this->belongsTo(Kos::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function propertyOwner()
    {
        return $this->belongsTo(PropertyOwner::class);
    }

    public function recipientBankAccount()
    {
        return $this->belongsTo(PropertyOwnerBankAccount::class, 'recipient_bank_account_id');
    }

    /**
     * Legacy payouts have no immutable recipient snapshot. New payouts use the
     * snapshot fields; this relation remains only for legacy records.
     */
    public function propertyOwnerBankAccount()
    {
        return $this->belongsTo(PropertyOwnerBankAccount::class, 'property_owner_id', 'property_owner_id');
    }

    public function hasRecipientSnapshot(): bool
    {
        return $this->recipient_bank_name !== null
            && $this->recipient_account_number !== null
            && $this->recipient_account_holder_name !== null;
    }

    public function maskedRecipientAccountNumber(): string
    {
        $number = (string) $this->recipient_account_number;
        if ($number === '') {
            return '-';
        }

        $length = mb_strlen($number);

        return $length <= 4
            ? str_repeat('*', $length)
            : str_repeat('*', $length - 4).mb_substr($number, -4);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function items()
    {
        return $this->hasMany(PayoutItem::class);
    }

    public function adjustments()
    {
        return $this->hasMany(PayoutAdjustment::class);
    }

    public function disbursements()
    {
        return $this->hasMany(PayoutDisbursement::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isTransferred(): bool
    {
        return $this->status === self::STATUS_TRANSFERRED;
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Status yang masih boleh di-transfer (pending baru / rejected resubmit).
     */
    public static function transferableStatuses(): array
    {
        return [self::STATUS_PENDING, self::STATUS_REJECTED];
    }
}
