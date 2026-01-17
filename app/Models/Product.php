<?php

namespace App\Models;

use Gloudemans\Shoppingcart\CanBeBought;
use Gloudemans\Shoppingcart\Contracts\Buyable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model implements Buyable
{
    use SoftDeletes, CanBeBought;

    protected $table = 'products';

    protected $guarded = [
        'id'
    ];

    public const MOQ_CONFIG = [
        'kg' => ['min' => 50, 'increment' => 10],
        'ikat' => ['min' => 20, 'increment' => 5],
        'buah' => ['min' => 10, 'increment' => 5],
        'sisir' => ['min' => 10, 'increment' => 5],
        'ekor' => ['min' => 10, 'increment' => 5],
        'pack' => ['min' => 20, 'increment' => 5],
        'butir' => ['min' => 100, 'increment' => 50],
        'default' => ['min' => 50, 'increment' => 10],
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        static::creating(function ($product) {
            $product->slug = Str::slug($product->name);
        });

        static::updating(function ($product) {
            $product->slug = Str::slug($product->name);
        });
    }

    protected function scopeFilter(Builder $query, array $filters): void
    {
        $query->when($filters['search'] ?? null, function (Builder $query, $search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('category', function (Builder $q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
        });

        $query->when($filters['categories'] ?? null, function (Builder $query, $categories) {
            $query->whereHas('category', function (Builder $q) use ($categories) {
                $q->whereIn('name', (array) $categories);
            });
        });

        $query->when($filters['price_min'] ?? null, function (Builder $query, $price_min) {
            $query->where('price', '>=', $price_min);
        });

        $query->when($filters['price_max'] ?? null, function (Builder $query, $price_max) {
            $query->where('price', '<=', $price_max);
        });
    }

    protected function scopeSort(Builder $query, string $sort_options): void
    {
        match ($sort_options) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'created_at_asc' => $query->orderBy('created_at', 'asc'),
            'created_at_desc' => $query->orderBy('created_at', 'desc'),
            'all' => $query->latest(),
        };
    }

    public function getBuyableIdentifier($options = null)
    {
        return $this->id;
    }

    public function getBuyableDescription($options = null)
    {
        return $this->name;
    }

    public function getBuyablePrice($options = null)
    {
        return $this->price;
    }

    public function getBuyableWeight($options = null)
    {
        return $this->weight;
    }

    public function getActivePromotion()
    {
        return $this->promotions()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now());
            })
            ->first();
    }

    public function getMinOrderQtyAttribute($value)
    {
        // If custom MOQ is set in database, use it
        if (!is_null($value)) {
            return $value;
        }

        // Otherwise use unit-based default
        $config = self::MOQ_CONFIG[$this->unit] ?? self::MOQ_CONFIG['default'];
        return $config['min'];
    }

    public function getIncrementQtyAttribute($value)
    {
        // If custom increment is set in database, use it
        if (!is_null($value)) {
            return $value;
        }

        // Otherwise use unit-based default
        $config = self::MOQ_CONFIG[$this->unit] ?? self::MOQ_CONFIG['default'];
        return $config['increment'];
    }
    public function validateQuantity(int $quantity): array
    {
        $minQty = $this->min_order_qty;
        $incrementQty = $this->increment_qty;

        if ($quantity < $minQty) {
            return [
                'valid' => false,
                'message' => "Minimal pembelian untuk {$this->name} adalah {$minQty} {$this->unit}"
            ];
        }

        // Check if quantity is a valid increment from minimum
        $diff = $quantity - $minQty;
        if ($diff % $incrementQty !== 0) {
            return [
                'valid' => false,
                'message' => "Jumlah pembelian harus kelipatan {$incrementQty} {$this->unit} dari minimal {$minQty} {$this->unit}"
            ];
        }

        return ['valid' => true, 'message' => ''];
    }

    public function isQuantityValid(int $quantity): bool
    {
        return $this->validateQuantity($quantity)['valid'];
    }

    public function getDiscountedPrice()
    {
        $promotion = $this->getActivePromotion();
        if (!$promotion) {
            return null;
        }

        if ($promotion->type === 'percentage') {
            return $this->price - ($this->price * ($promotion->value / 100));
        }

        if ($promotion->type === 'fixed') {
            return max(0, $this->price - $promotion->value);
        }

        return null;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }
}
