<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AffiliateCommission extends Model
{
    use HasFactory;

    protected $fillable = [
        'referrer_id',
        'referee_id',
        'reference_type',
        'reference_id',
        'referee_earnings',
        'commission_percent',
        'commission_amount',
        'status',
        'paid_at'
    ];

    protected $casts = [
        'referee_earnings' => 'decimal:2',
        'commission_percent' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'paid_at' => 'datetime',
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
     * Get the reference model (earning source).
     */
    public function reference()
    {
        $type = 'App\\Models\\' . $this->reference_type;
        
        if (!class_exists($type)) {
            return null;
        }

        return $this->morphTo();
    }

    /**
     * Scope for pending commissions.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for paid commissions.
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Mark commission as paid.
     */
    public function markAsPaid()
    {
        return $this->update([
            'status' => 'paid',
            'paid_at' => now()
        ]);
    }
}
