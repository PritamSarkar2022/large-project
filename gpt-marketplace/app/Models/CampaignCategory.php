<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CampaignCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'min_price',
        'max_price',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
        ];
    }

    public function ptcAds()
    {
        return $this->hasMany(PtcAd::class, 'category_id');
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'category_id');
    }

    /**
     * Check if price is within allowed range.
     */
    public function isValidPrice($price): bool
    {
        return $price >= $this->min_price && $price <= $this->max_price;
    }

    /**
     * Scope for active categories.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
