<?php

namespace App\Models;

use App\Traits\HasIntegerRupiah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayoutItem extends Model
{
    use HasFactory, HasIntegerRupiah;

    protected $fillable = [
        'payout_id',
        'pembayaran_id',
        'gross_rent',
        'penalty_excluded',
        'commission_type',
        'commission_rate',
        'commission_amount',
        'net_amount',
    ];

    protected $casts = [
        'gross_rent' => 'decimal:2',
        'penalty_excluded' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'gross_rent_rp' => 'integer',
        'penalty_excluded_rp' => 'integer',
        'commission_amount_rp' => 'integer',
        'net_amount_rp' => 'integer',
    ];

    /**
     * @var array<string, string>
     */
    protected array $rupiahColumns = [
        'gross_rent' => 'gross_rent_rp',
        'penalty_excluded' => 'penalty_excluded_rp',
        'commission_amount' => 'commission_amount_rp',
        'net_amount' => 'net_amount_rp',
    ];

    public function getGrossRentAttribute($value): ?int
    {
        return $this->getRupiahValue('gross_rent', $value);
    }

    public function setGrossRentAttribute($value): void
    {
        $this->setRupiahValue('gross_rent', $value);
    }

    public function getPenaltyExcludedAttribute($value): ?int
    {
        return $this->getRupiahValue('penalty_excluded', $value);
    }

    public function setPenaltyExcludedAttribute($value): void
    {
        $this->setRupiahValue('penalty_excluded', $value);
    }

    public function getCommissionAmountAttribute($value): ?int
    {
        return $this->getRupiahValue('commission_amount', $value);
    }

    public function setCommissionAmountAttribute($value): void
    {
        $this->setRupiahValue('commission_amount', $value);
    }

    public function getNetAmountAttribute($value): ?int
    {
        return $this->getRupiahValue('net_amount', $value);
    }

    public function setNetAmountAttribute($value): void
    {
        $this->setRupiahValue('net_amount', $value);
    }

    public function payout()
    {
        return $this->belongsTo(Payout::class);
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class);
    }
}
