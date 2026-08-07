<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'balance',
        'pending_balance',
        'locked_balance',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'pending_balance' => 'decimal:2',
            'locked_balance' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get total available balance (including pending for earning wallet).
     */
    public function getTotalAvailableAttribute()
    {
        if ($this->type === 'earning') {
            return $this->balance + $this->pending_balance;
        }
        return $this->balance;
    }

    /**
     * Credit amount to wallet.
     */
    public function credit($amount, $category, $description = null, $referenceType = null, $referenceId = null)
    {
        $this->increment('balance', $amount);
        
        Transaction::create([
            'user_id' => $this->user_id,
            'wallet_id' => $this->id,
            'type' => 'credit',
            'category' => $category,
            'amount' => $amount,
            'balance_after' => $this->balance,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);

        return $this;
    }

    /**
     * Debit amount from wallet.
     */
    public function debit($amount, $category, $description = null, $referenceType = null, $referenceId = null)
    {
        if ($this->balance < $amount) {
            throw new \Exception('Insufficient balance');
        }

        $this->decrement('balance', $amount);
        
        Transaction::create([
            'user_id' => $this->user_id,
            'wallet_id' => $this->id,
            'type' => 'debit',
            'category' => $category,
            'amount' => $amount,
            'balance_after' => $this->balance,
            'description' => $description,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);

        return $this;
    }

    /**
     * Lock amount in escrow.
     */
    public function lockForEscrow($amount)
    {
        if ($this->balance < $amount) {
            return false;
        }

        $this->decrement('balance', $amount);
        $this->increment('locked_balance', $amount);

        return true;
    }

    /**
     * Release amount from escrow.
     */
    public function releaseFromEscrow($amount)
    {
        if ($this->locked_balance < $amount) {
            return false;
        }

        $this->decrement('locked_balance', $amount);
        $this->increment('balance', $amount);

        return true;
    }

    /**
     * Move from pending to available (after hold period).
     */
    public function releasePending($amount)
    {
        if ($this->pending_balance < $amount) {
            return false;
        }

        $this->decrement('pending_balance', $amount);
        $this->increment('balance', $amount);

        return true;
    }
}
