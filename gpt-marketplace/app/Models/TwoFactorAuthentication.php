<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TwoFactorAuthentication extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'secret',
        'enabled',
        'recovery_codes',
        'enabled_at',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'recovery_codes' => 'array',
            'enabled_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate recovery codes.
     */
    public function generateRecoveryCodes($count = 10)
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(4) . '-' . Str::random(4));
        }
        
        $this->update(['recovery_codes' => $codes]);
        
        return $codes;
    }

    /**
     * Verify and consume a recovery code.
     */
    public function verifyRecoveryCode($code)
    {
        $codes = $this->recovery_codes ?? [];
        $index = array_search($code, $codes);
        
        if ($index !== false) {
            unset($codes[$index]);
            $this->update(['recovery_codes' => array_values($codes)]);
            return true;
        }
        
        return false;
    }
}
