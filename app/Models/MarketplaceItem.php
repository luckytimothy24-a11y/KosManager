<?php

namespace App\Models;

use App\Traits\HasIntegerRupiah;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceItem extends Model
{
    use HasFactory, HasIntegerRupiah;

    protected $fillable = [
        'user_id',
        'kos_id',
        'title',
        'description',
        'price',
        'condition',
        'category',
        'status',
        'image_path',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'price_rp' => 'integer',
    ];

    /**
     * @var array<string, string>
     */
    protected array $rupiahColumns = [
        'price' => 'price_rp',
    ];

    public function getPriceAttribute($value): ?int
    {
        return $this->getRupiahValue('price', $value);
    }

    public function setPriceAttribute($value): void
    {
        $this->setRupiahValue('price', $value);
    }

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_SOLD = 'sold';

    public const CONDITION_NEW = 'baru';

    public const CONDITION_USED = 'bekas';

    public const CONDITION_SLIGHTLY_DAMAGED = 'rusak_ringan';

    public const CATEGORY_ELECTRONICS = 'elektronik';

    public const CATEGORY_FURNITURE = 'furniture';

    public const CATEGORY_CLOTHING = 'pakaian';

    public const CATEGORY_BOOKS = 'buku';

    public const CATEGORY_OTHER = 'lainnya';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(MarketplaceTransaction::class, 'item_id');
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function isSold(): bool
    {
        return $this->status === self::STATUS_SOLD;
    }
}
