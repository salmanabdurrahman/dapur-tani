<?php

namespace App\Models;

use App\Enums\NegotiationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceNegotiation extends Model
{
    protected $table = 'price_negotiations';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => NegotiationStatus::class,
        'original_price' => 'decimal:2',
        'requested_price' => 'decimal:2',
        'counter_price' => 'decimal:2',
        'final_price' => 'decimal:2',
        'valid_until' => 'date',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Check if negotiation is still valid and can be used.
     */
    public function isValid(): bool
    {
        if (!in_array($this->status, [NegotiationStatus::APPROVED, NegotiationStatus::ACCEPTED])) {
            return false;
        }

        if ($this->valid_until && $this->valid_until->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Get the effective price for this negotiation.
     */
    public function getEffectivePrice(): float
    {
        return $this->final_price ?? $this->counter_price ?? $this->requested_price;
    }

    /**
     * Get the minimum quantity required for this price.
     */
    public function getMinQuantity(): int
    {
        return $this->min_quantity ?? $this->counter_min_quantity ?? $this->requested_quantity;
    }

    /**
     * Calculate discount percentage from original price.
     */
    public function getDiscountPercentage(): float
    {
        if ($this->original_price == 0) {
            return 0;
        }

        $effectivePrice = $this->getEffectivePrice();
        $discount = (($this->original_price - $effectivePrice) / $this->original_price) * 100;

        return round($discount, 1);
    }

    /**
     * Check if buyer meets minimum quantity requirement.
     */
    public function meetsMinQuantity(int $quantity): bool
    {
        return $quantity >= $this->getMinQuantity();
    }

    /**
     * Get days remaining until expiry.
     */
    public function getDaysRemaining(): ?int
    {
        if (!$this->valid_until) {
            return null;
        }

        if ($this->valid_until->isPast()) {
            return 0;
        }

        return now()->diffInDays($this->valid_until);
    }

    /**
     * Scope for valid and usable negotiations.
     */
    public function scopeValid($query)
    {
        return $query->whereIn('status', [NegotiationStatus::APPROVED, NegotiationStatus::ACCEPTED])
            ->where(function ($q) {
                $q->whereNull('valid_until')
                    ->orWhere('valid_until', '>=', now()->toDateString());
            });
    }

    /**
     * Find valid negotiation for buyer-product pair.
     */
    public static function findValidForBuyerProduct(int $buyerId, int $productId): ?self
    {
        return self::where('buyer_id', $buyerId)
            ->where('product_id', $productId)
            ->valid()
            ->orderByDesc('created_at')
            ->first();
    }
}
