<?php

namespace App\Models;

use App\Enums\ContractStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FarmingContract extends Model
{
    use SoftDeletes;

    protected $table = 'farming_contracts';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => ContractStatus::class,
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'agreed_price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function ($contract) {
            $contract->contract_number = 'FC-' . strtoupper(Str::random(8));
        });
    }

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

    public function getRemainingQuantity(): int
    {
        return $this->total_quantity - $this->delivered_quantity;
    }

    public function getProgressPercentage(): float
    {
        if ($this->total_quantity == 0) {
            return 0;
        }
        return round(($this->delivered_quantity / $this->total_quantity) * 100, 1);
    }

    public function getTotalValue(): float
    {
        return $this->total_quantity * $this->agreed_price;
    }

    public function getExpectedDeliveries(): int
    {
        return (int) ceil($this->total_quantity / $this->delivery_quantity);
    }

    public function getFrequencyLabel(): string
    {
        return match ($this->delivery_frequency) {
            'weekly' => 'Mingguan',
            'biweekly' => '2 Minggu Sekali',
            'monthly' => 'Bulanan',
            default => $this->delivery_frequency,
        };
    }

    public function canBeApproved(): bool
    {
        return $this->status === ContractStatus::PENDING_APPROVAL;
    }

    public function canRecordDelivery(): bool
    {
        return in_array($this->status, [ContractStatus::ACTIVE, ContractStatus::DELIVERING]);
    }
}
