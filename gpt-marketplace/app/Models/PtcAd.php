<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PtcAd extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'url',
        'price_per_click',
        'total_clicks',
        'clicked_count',
        'duration_seconds',
        'status',
        'is_featured',
        'featured_fee',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'escrow_amount',
    ];

    protected function casts(): array
    {
        return [
            'price_per_click' => 'decimal:4',
            'is_featured' => 'boolean',
            'featured_fee' => 'decimal:2',
            'escrow_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(CampaignCategory::class, 'category_id');
    }

    public function clicks()
    {
        return $this->hasMany(PtcClick::class, 'ptc_ad_id');
    }

    /**
     * Check if ad is active and available for clicking.
     */
    public function isActiveAndAvailable(): bool
    {
        return $this->status === 'active' 
            && $this->clicked_count < $this->total_clicks;
    }

    /**
     * Get remaining clicks.
     */
    public function getRemainingClicksAttribute()
    {
        return max(0, $this->total_clicks - $this->clicked_count);
    }

    /**
     * Calculate total cost including featured fee.
     */
    public function getTotalCostAttribute()
    {
        return ($this->price_per_click * $this->total_clicks) + $this->featured_fee;
    }

    /**
     * Increment click count.
     */
    public function incrementClicks()
    {
        $this->increment('clicked_count');
        
        if ($this->clicked_count >= $this->total_clicks) {
            $this->update(['status' => 'completed']);
        }
    }

    /**
     * Scope for active ads.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->whereColumn('clicked_count', '<', 'total_clicks');
    }

    /**
     * Scope for pending review.
     */
    public function scopePendingReview($query)
    {
        return $query->where('status', 'pending_review');
    }
}
