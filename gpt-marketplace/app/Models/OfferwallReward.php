<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfferwallReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider_id',
        'transaction_id',
        'amount',
        'status',
        'verified_at',
        'credited_at',
        'rejection_reason',
        'raw_data'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'verified_at' => 'datetime',
        'credited_at' => 'datetime',
        'raw_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function provider()
    {
        return $this->belongsTo(OfferwallProvider::class, 'provider_id');
    }

    /**
     * Check if reward is still in hold period.
     */
    public function isInHoldPeriod()
    {
        if ($this->status !== 'verified') {
            return false;
        }

        $holdDays = $this->provider->hold_days ?? 30;
        $holdUntil = $this->verified_at->copy()->addDays($holdDays);
        
        return now()->lt($holdUntil);
    }

    /**
     * Get days remaining until credit.
     */
    public function getDaysRemainingAttribute()
    {
        if (!$this->verified_at || $this->status === 'credited') {
            return 0;
        }

        $holdDays = $this->provider->hold_days ?? 30;
        $holdUntil = $this->verified_at->copy()->addDays($holdDays);
        
        return max(0, now()->diffInDays($holdUntil, false));
    }

    /**
     * Scope for rewards ready to be credited.
     */
    public function scopeReadyToCredit($query)
    {
        return $query->where('status', 'verified')
            ->whereHas('provider', function ($q) {
                $q->select('id', 'hold_days');
            })
            ->whereRaw('verified_at + INTERVAL hold_days DAY <= NOW()');
    }
}
