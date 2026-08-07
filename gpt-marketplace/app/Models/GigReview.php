<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GigReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_order_id',
        'gig_id',
        'reviewer_id',
        'seller_id',
        'rating',
        'comment',
        'seller_response_sent',
        'seller_response',
        'seller_responded_at'
    ];

    protected $casts = [
        'rating' => 'integer',
        'seller_response_sent' => 'boolean',
        'seller_responded_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(GigOrder::class, 'gig_order_id');
    }

    public function gig()
    {
        return $this->belongsTo(Gig::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * Send seller response.
     */
    public function sendResponse(string $response)
    {
        $this->update([
            'seller_response' => $response,
            'seller_response_sent' => true,
            'seller_responded_at' => now()
        ]);
    }
}
