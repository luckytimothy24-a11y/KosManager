<?php

namespace App\Models;

use App\Traits\HasIntegerRupiah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayoutDisbursement extends Model
{
    use HasFactory, HasIntegerRupiah;

    protected $fillable = [
        'payout_id',
        'idempotency_key',
        'amount',
        'status',
        'proof_path',
        'transferred_at',
        'verified_at',
        'verified_by',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_rp' => 'integer',
        'transferred_at' => 'datetime',
        'verified_at' => 'datetime',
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

    public function payout()
    {
        return $this->belongsTo(Payout::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
