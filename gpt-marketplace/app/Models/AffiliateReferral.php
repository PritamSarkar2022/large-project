<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AffiliateReferral extends Model
{
    use HasFactory;

    protected $fillable = [
        'referrer_id',
        'referee_id',
        'commission_earned'
    ];

    protected $casts = [
        'commission_earned' => 'decimal:2',
    ];

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referee()
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    /**
     * Get total commissions earned from this referral.
     */
    public function getTotalCommissionsAttribute()
    {
        return AffiliateCommission::where('referrer_id', $this->referrer_id)
            ->where('referee_id', $this->referee_id)
            ->where('status', 'paid')
            ->sum('commission_amount');
    }
}
