<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class IdentityVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'id_front_image',
        'id_back_image',
        'selfie_image',
        'status',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
        'images_deleted',
        'images_deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'images_deleted' => 'boolean',
            'images_deleted_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Approve verification and delete images (Privacy-First).
     */
    public function approve($reviewedBy)
    {
        $this->update([
            'status' => 'approved',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);

        // Delete all images for privacy
        $this->deleteImages();

        // Mark user as verified
        $this->user->update(['is_verified' => true]);

        return true;
    }

    /**
     * Reject verification and delete images.
     */
    public function reject($reviewedBy, $reason)
    {
        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);

        // Delete all images for privacy
        $this->deleteImages();

        return true;
    }

    /**
     * Delete all uploaded images.
     */
    public function deleteImages()
    {
        $images = [
            $this->id_front_image,
            $this->id_back_image,
            $this->selfie_image,
        ];

        foreach ($images as $image) {
            if ($image && Storage::disk('public')->exists($image)) {
                Storage::disk('public')->delete($image);
            }
        }

        $this->update([
            'images_deleted' => true,
            'images_deleted_at' => now(),
            'id_front_image' => null,
            'id_back_image' => null,
            'selfie_image' => null,
        ]);
    }

    /**
     * Scope for pending verifications.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
