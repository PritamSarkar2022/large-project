<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfferwallProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'api_key',
        'iframe_url',
        'is_active',
        'hold_days',
        'settings'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'hold_days' => 'integer',
        'settings' => 'array',
    ];

    public function rewards()
    {
        return $this->hasMany(OfferwallReward::class);
    }

    public function getIframeUrlAttribute($value)
    {
        if (!$value) {
            return null;
        }
        
        // Add user identifier to iframe URL for tracking
        return $value . '&user_id={user_id}';
    }
}
