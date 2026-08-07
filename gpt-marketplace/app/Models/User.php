<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use App\Models\Wallet;
use App\Models\TwoFactorAuthentication;
use App\Models\IpLog;
use App\Models\IdentityVerification;
use App\Models\Ticket;
use App\Models\ChatMessage;
use App\Models\AffiliateReferral;
use App\Models\AffiliateCommission;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'avatar',
        'country',
        'registration_ip',
        'registration_country',
        'is_verified',
        'is_frozen',
        'freeze_reason',
        'quality_score',
        'total_earned',
        'total_spent',
        'referral_code',
        'referred_by',
        'affiliate_earnings',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_frozen' => 'boolean',
            'quality_score' => 'integer',
            'total_earned' => 'decimal:2',
            'total_spent' => 'decimal:2',
            'affiliate_earnings' => 'decimal:2',
        ];
    }

    /**
     * Boot method to generate referral code on creation.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->referral_code)) {
                $user->referral_code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
            }
            if (empty($user->username)) {
                $user->username = 'user_' . $user->referral_code;
            }
        });
    }

    /**
     * Get wallets for the user.
     */
    public function wallets()
    {
        return $this->hasMany(Wallet::class);
    }

    /**
     * Get earning wallet.
     */
    public function earningWallet()
    {
        return $this->hasOne(Wallet::class)->where('type', 'earning');
    }

    /**
     * Get advertising wallet.
     */
    public function advertisingWallet()
    {
        return $this->hasOne(Wallet::class)->where('type', 'advertising');
    }

    /**
     * Get 2FA settings.
     */
    public function twoFactorAuth()
    {
        return $this->hasOne(TwoFactorAuthentication::class);
    }

    /**
     * Get IP logs.
     */
    public function ipLogs()
    {
        return $this->hasMany(IpLog::class);
    }

    /**
     * Get identity verification.
     */
    public function identityVerification()
    {
        return $this->hasOne(IdentityVerification::class);
    }

    /**
     * Get tickets.
     */
    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Get chat messages.
     */
    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    /**
     * Get referred users.
     */
    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /**
     * Get referrer.
     */
    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    /**
     * Get affiliate referrals.
     */
    public function affiliateReferrals()
    {
        return $this->hasMany(AffiliateReferral::class, 'referrer_id');
    }

    /**
     * Get affiliate commissions.
     */
    public function affiliateCommissions()
    {
        return $this->hasMany(AffiliateCommission::class, 'referrer_id');
    }

    /**
     * Check if user is admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is staff.
     */
    public function isStaff(): bool
    {
        return $this->hasAnyRole(['admin', 'staff']);
    }

    /**
     * Check if user can access high-paying tasks.
     */
    public function canAccessHighPayingTasks(): bool
    {
        $threshold = config('app.quality_score_threshold', 80);
        return $this->quality_score >= $threshold && !$this->is_frozen;
    }

    /**
     * Calculate quality score based on approved submissions.
     */
    public function calculateQualityScore()
    {
        $totalSubmissions = $this->taskSubmissions()->count();
        if ($totalSubmissions === 0) {
            return 100;
        }
        
        $approvedSubmissions = $this->taskSubmissions()
            ->where('status', 'approved')
            ->count();
        
        $score = round(($approvedSubmissions / $totalSubmissions) * 100);
        $this->update(['quality_score' => $score]);
        
        return $score;
    }

    /**
     * Get profile URL.
     */
    public function getProfileUrlAttribute()
    {
        return url('/@' . $this->username);
    }
}
