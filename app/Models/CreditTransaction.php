<?php

namespace App\Models;

use App\Enums\CreditTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditTransaction extends Model
{
    protected $table = 'credit_transactions';

    protected $guarded = ['id'];

    protected $casts = [
        'type' => CreditTransactionType::class,
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'due_date' => 'date',
        'is_paid' => 'boolean',
        'paid_at' => 'datetime',
    ];

    public function creditLimit(): BelongsTo
    {
        return $this->belongsTo(CreditLimit::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isOverdue(): bool
    {
        return !$this->is_paid && $this->due_date && $this->due_date->isPast();
    }

    public function getDaysUntilDue(): ?int
    {
        if (!$this->due_date || $this->is_paid) {
            return null;
        }
        return now()->diffInDays($this->due_date, false);
    }
}
