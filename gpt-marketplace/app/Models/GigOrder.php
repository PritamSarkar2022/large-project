<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GigOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_id',
        'buyer_id',
        'seller_id',
        'amount',
        'commission',
        'seller_earnings',
        'status',
        'buyer_requirements',
        'delivery_note',
        'delivery_files',
        'delivered_at',
        'completed_at',
        'cancelled_at',
        'cancellation_reason'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'commission' => 'decimal:2',
        'seller_earnings' => 'decimal:2',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'delivery_files' => 'array',
    ];

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function review()
    {
        return $this->hasOne(GigReview::class, 'gig_order_id');
    }

    /**
     * Check if order can be reviewed.
     */
    public function canBeReviewed()
    {
        return $this->status === 'completed' && !$this->review;
    }

    /**
     * Scope for active orders.
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['pending', 'in_progress', 'delivered']);
    }
}
