<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CryptoDeposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'wallet_id',
        'cryptocurrency',
        'amount',
        'address',
        'txid',
        'confirmations',
        'required_confirmations',
        'status',
        'network_fee',
        'usd_value',
        'raw_data'
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'confirmations' => 'integer',
        'required_confirmations' => 'integer',
        'network_fee' => 'decimal:8',
        'usd_value' => 'decimal:2',
        'raw_data' => 'array',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMING = 'confirming';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Check if deposit has enough confirmations.
     */
    public function hasEnoughConfirmations()
    {
        return $this->confirmations >= $this->required_confirmations;
    }

    /**
     * Update confirmations count.
     */
    public function updateConfirmations(int $count)
    {
        $status = $this->hasEnoughConfirmations() 
            ? self::STATUS_COMPLETED 
            : self::STATUS_CONFIRMING;

        return $this->update([
            'confirmations' => $count,
            'status' => $status
        ]);
    }

    /**
     * Scope for pending deposits.
     */
    public function scopePending($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_CONFIRMING]);
    }

    /**
     * Scope for completed deposits.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }
}
