<?php

namespace App\Models;

use App\Traits\HasIntegerRupiah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayoutAdjustment extends Model
{
    use HasFactory, HasIntegerRupiah;

    protected $fillable = [
        'payout_id',
        'pembayaran_id',
        'type',
        'amount',
        'commission_delta',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'commission_delta' => 'decimal:2',
        'amount_rp' => 'integer',
        'commission_delta_rp' => 'integer',
    ];

    /**
     * @var array<string, string>
     */
    protected array $rupiahColumns = [
        'amount' => 'amount_rp',
        'commission_delta' => 'commission_delta_rp',
    ];

    public function getAmountAttribute($value): ?int
    {
        return $this->getRupiahValue('amount', $value);
    }

    public function setAmountAttribute($value): void
    {
        $this->setRupiahValue('amount', $value);
    }

    public function getCommissionDeltaAttribute($value): ?int
    {
        return $this->getRupiahValue('commission_delta', $value);
    }

    public function setCommissionDeltaAttribute($value): void
    {
        $this->setRupiahValue('commission_delta', $value);
    }

    public function payout()
    {
        return $this->belongsTo(Payout::class);
    }

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
