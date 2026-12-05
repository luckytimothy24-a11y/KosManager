<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OwnerProfile extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'id_card_number',
        'id_card_image',
        'verification_status',
        'rejection_reason',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'verification_status' => 'string',
        'id_card_number' => 'encrypted',
        'verified_at' => 'datetime',
        'verified_by' => 'integer',
    ];

    protected $hidden = [
        'id_card_number',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isPending(): bool
    {
        return $this->verification_status === self::STATUS_PENDING;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::STATUS_VERIFIED;
    }

    public function isRejected(): bool
    {
        return $this->verification_status === self::STATUS_REJECTED;
    }

    public function statusLabel(): string
    {
        return match ($this->verification_status) {
            self::STATUS_PENDING => 'Menunggu Verifikasi',
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            default => ucfirst((string) $this->verification_status),
        };
    }

    public function maskedIdCardNumber(): string
    {
        $number = (string) ($this->id_card_number ?? '');

        if ($number === '') {
            return '-';
        }

        if (mb_strlen($number) <= 4) {
            return str_repeat('*', mb_strlen($number));
        }

        return str_repeat('*', mb_strlen($number) - 4).mb_substr($number, -4);
    }
}
