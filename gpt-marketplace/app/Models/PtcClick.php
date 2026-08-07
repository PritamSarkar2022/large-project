<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PtcClick extends Model
{
    use HasFactory;

    protected $fillable = [
        'ptc_ad_id',
        'user_id',
        'ip_address',
        'user_agent',
        'status',
        'view_duration',
        'used_visibility_api',
        'tab_switches',
        'reward_amount',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'used_visibility_api' => 'boolean',
            'reward_amount' => 'decimal:4',
            'completed_at' => 'datetime',
        ];
    }

    public function ptcAd()
    {
        return $this->belongsTo(PtcAd::class, 'ptc_ad_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if click is valid for reward.
     */
    public function isValidForReward(): bool
    {
        return $this->status === 'completed' 
            && $this->used_visibility_api 
            && $this->tab_switches === 0
            && $this->view_duration >= $this->ptcAd->duration_seconds;
    }

    /**
     * Mark click as fraudulent.
     */
    public function markAsFraudulent()
    {
        $this->update([
            'status' => 'fraudulent',
            'reward_amount' => 0,
        ]);
    }

    /**
     * Complete click and calculate reward.
     */
    public function completeClick($duration)
    {
        $requiredDuration = $this->ptcAd->duration_seconds;
        
        if ($duration >= $requiredDuration && $this->tab_switches === 0) {
            $this->update([
                'status' => 'completed',
                'view_duration' => $duration,
                'reward_amount' => $this->ptcAd->price_per_click,
                'completed_at' => now(),
            ]);
            return true;
        }

        return false;
    }

    /**
     * Scope for completed clicks.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for fraudulent clicks.
     */
    public function scopeFraudulent($query)
    {
        return $query->where('status', 'fraudulent');
    }
}
