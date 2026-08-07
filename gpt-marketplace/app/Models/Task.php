<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'instructions',
        'task_type',
        'budget',
        'slots_available',
        'slots_filled',
        'status',
        'is_featured',
        'featured_fee',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'escrow_amount',
        'completion_deadline_days',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'featured_fee' => 'decimal:2',
            'budget' => 'decimal:2',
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

    public function submissions()
    {
        return $this->hasMany(TaskSubmission::class);
    }

    /**
     * Check if task is active and has available slots.
     */
    public function isActiveAndAvailable(): bool
    {
        return $this->status === 'active' 
            && $this->slots_filled < $this->slots_available;
    }

    /**
     * Get remaining slots.
     */
    public function getRemainingSlotsAttribute()
    {
        return max(0, $this->slots_available - $this->slots_filled);
    }

    /**
     * Calculate total cost including featured fee.
     */
    public function getTotalCostAttribute()
    {
        return ($this->budget * $this->slots_available) + $this->featured_fee;
    }

    /**
     * Increment filled slots.
     */
    public function incrementFilledSlots()
    {
        $this->increment('slots_filled');
        
        if ($this->slots_filled >= $this->slots_available) {
            $this->update(['status' => 'completed']);
        }
    }

    /**
     * Scope for active tasks.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->whereColumn('slots_filled', '<', 'slots_available');
    }

    /**
     * Scope for pending review.
     */
    public function scopePendingReview($query)
    {
        return $query->where('status', 'pending_review');
    }
}
