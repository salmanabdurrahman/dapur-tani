<?php

namespace App\Models;

use App\Enums\CreditStatus;
use App\Enums\CreditTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditLimit extends Model
{
    protected $table = 'credit_limits';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => CreditStatus::class,
        'credit_limit' => 'decimal:2',
        'credit_used' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supplier_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    public function getAvailableCredit(): float
    {
        return max(0, $this->credit_limit - $this->credit_used);
    }

    public function getUsagePercentage(): float
    {
        if ($this->credit_limit == 0) {
            return 0;
        }
        return round(($this->credit_used / $this->credit_limit) * 100, 1);
    }

    public function canUseCredit(float $amount): bool
    {
        return $this->status === CreditStatus::APPROVED && $this->getAvailableCredit() >= $amount;
    }

    public function useCredit(float $amount, ?int $orderId = null, ?string $description = null): CreditTransaction
    {
        $this->increment('credit_used', $amount);

        return $this->transactions()->create([
            'order_id' => $orderId,
            'type' => CreditTransactionType::USAGE,
            'amount' => $amount,
            'balance_after' => $this->credit_used,
            'description' => $description ?? 'Penggunaan kredit untuk pesanan',
            'due_date' => now()->addDays($this->credit_term_days),
        ]);
    }

    public function payCredit(float $amount, ?string $description = null): CreditTransaction
    {
        $this->decrement('credit_used', min($amount, $this->credit_used));

        return $this->transactions()->create([
            'type' => CreditTransactionType::PAYMENT,
            'amount' => $amount,
            'balance_after' => $this->credit_used,
            'description' => $description ?? 'Pembayaran kredit',
            'is_paid' => true,
            'paid_at' => now(),
        ]);
    }

    public function getOutstandingTransactions()
    {
        return $this->transactions()
            ->where('type', CreditTransactionType::USAGE)
            ->where('is_paid', false)
            ->orderBy('due_date')
            ->get();
    }

    public function getOverdueAmount(): float
    {
        return $this->transactions()
            ->where('type', CreditTransactionType::USAGE)
            ->where('is_paid', false)
            ->where('due_date', '<', now())
            ->sum('amount');
    }
}
