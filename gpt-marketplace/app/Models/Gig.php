<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Gig extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'description',
        'deliverables',
        'price',
        'delivery_days',
        'status',
        'views',
        'orders_count',
        'average_rating',
        'images',
        'packages',
        'faqs',
        'requirements',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'images' => 'array',
            'packages' => 'array',
            'faqs' => 'array',
            'requirements' => 'array',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($gig) {
            if (empty($gig->slug)) {
                $gig->slug = Str::slug($gig->title) . '-' . Str::random(6);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orders()
    {
        return $this->hasMany(GigOrder::class);
    }

    public function reviews()
    {
        return $this->hasMany(GigReview::class);
    }

    /**
     * Get profile URL for SEO.
     */
    public function getProfileUrlAttribute()
    {
        return url('/@' . $this->user->username . '/' . $this->slug);
    }

    /**
     * Increment view count.
     */
    public function incrementViews()
    {
        $this->increment('views');
    }

    /**
     * Calculate average rating from reviews.
     */
    public function calculateAverageRating()
    {
        $avg = $this->reviews()->avg('rating') ?? 0;
        $this->update(['average_rating' => round($avg, 2)]);
        return $avg;
    }

    /**
     * Scope for active gigs.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
