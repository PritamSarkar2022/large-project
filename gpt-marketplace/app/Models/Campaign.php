<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'type',
        'price_per_task',
        'total_tasks',
        'completed_tasks',
        'status',
        'is_featured',
        'featured_fee',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'escrow_balance',
    ];

    protected $casts = [
        'price_per_task' => 'decimal:2',
        'featured_fee' => 'decimal:2',
        'escrow_balance' => 'decimal:2',
        'is_featured' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CampaignCategory::class, 'category_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
