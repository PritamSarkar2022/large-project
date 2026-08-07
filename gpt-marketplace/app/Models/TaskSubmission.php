<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'user_id',
        'submission_text',
        'submission_images',
        'submission_file',
        'status',
        'admin_note',
        'rejection_reason',
        'reward_amount',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'submission_images' => 'array',
            'reward_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function review()
    {
        return $this->hasOne(TaskReview::class, 'task_submission_id');
    }

    /**
     * Approve submission and release payment.
     */
    public function approve($reviewedBy)
    {
        $this->update([
            'status' => 'approved',
            'admin_note' => 'Submission approved',
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);

        // Create review
        TaskReview::create([
            'task_submission_id' => $this->id,
            'task_id' => $this->task_id,
            'worker_id' => $this->user_id,
            'advertiser_id' => $this->task->user_id,
            'rating' => 5,
        ]);

        // Release escrow to worker
        $workerWallet = $this->user->earningWallet;
        if ($workerWallet) {
            $workerWallet->credit(
                $this->reward_amount,
                'task_reward',
                "Task completion: {$this->task->title}",
                TaskSubmission::class,
                $this->id
            );
        }

        // Update worker's total earned
        $this->user->increment('total_earned', $this->reward_amount);

        // Update worker's quality score
        $this->user->calculateQualityScore();

        return true;
    }

    /**
     * Reject submission.
     */
    public function reject($reviewedBy, $reason)
    {
        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);

        // Refund escrow to advertiser
        $advertiserWallet = $this->task->user->advertisingWallet;
        if ($advertiserWallet) {
            $advertiserWallet->releaseFromEscrow($this->reward_amount);
        }

        // Decrement filled slots
        $this->task->decrement('slots_filled');

        // Update worker's quality score
        $this->user->calculateQualityScore();

        return true;
    }

    /**
     * Scope for submitted submissions.
     */
    public function scopeSubmitted($query)
    {
        return $query->where('status', 'submitted');
    }

    /**
     * Scope for approved submissions.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope for rejected submissions.
     */
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }
}
