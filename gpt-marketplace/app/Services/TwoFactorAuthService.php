<?php

namespace App\Services;

use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Renderer\RendererStyle\EyeFill;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Writer;
use App\Models\TwoFactorAuthentication;
use App\Models\User;

/**
 * 2FA Service using FREE Google Authenticator
 * No paid APIs - completely open source
 */
class TwoFactorAuthService
{
    protected Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
        $this->google2fa->setWindow(config('app.two_fa_window', 1));
    }

    /**
     * Generate secret key for user.
     */
    public function generateSecretKey(User $user): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /**
     * Generate QR code as SVG.
     */
    public function generateQrCodeSvg(User $user, string $secret): string
    {
        $issuer = config('app.two_fa_issuer', 'GPTMarketplace');
        $secretUrl = $this->google2fa->getQRCodeUrl(
            $issuer,
            $user->email,
            $secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(400, 0, null, null, EyeFill::inherit()),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);
        
        return $writer->writeString($secretUrl);
    }

    /**
     * Verify OTP code.
     */
    public function verifyCode(string $secret, string $code): bool
    {
        try {
            return $this->google2fa->verifyKey($secret, $code);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Enable 2FA for user.
     */
    public function enable2fa(User $user, string $secret): TwoFactorAuthentication
    {
        $twoFa = TwoFactorAuthentication::firstOrCreate(
            ['user_id' => $user->id],
            [
                'secret' => $secret,
                'enabled' => true,
                'enabled_at' => now(),
            ]
        );

        if (!$twoFa->recovery_codes) {
            $codes = $this->generateRecoveryCodes($twoFa);
            $twoFa->update(['recovery_codes' => $codes]);
        }

        return $twoFa;
    }

    /**
     * Disable 2FA for user.
     */
    public function disable2fa(User $user): bool
    {
        TwoFactorAuthentication::where('user_id', $user->id)->delete();
        return true;
    }

    /**
     * Generate recovery codes.
     */
    public function generateRecoveryCodes(TwoFactorAuthentication $twoFa): array
    {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $codes[] = strtoupper(substr(md5(uniqid(rand(), true) . $i), 0, 4) . '-' . substr(md5(uniqid(rand(), true) . $i), 4, 4));
        }

        $twoFa->update(['recovery_codes' => $codes]);

        return $codes;
    }

    /**
     * Verify recovery code.
     */
    public function verifyRecoveryCode(TwoFactorAuthentication $twoFa, string $code): bool
    {
        $codes = $twoFa->recovery_codes ?? [];
        $index = array_search(strtoupper($code), $codes);

        if ($index !== false) {
            unset($codes[$index]);
            $twoFa->update(['recovery_codes' => array_values($codes)]);
            return true;
        }

        return false;
    }

    /**
     * Check if user has 2FA enabled.
     */
    public function isEnabled(User $user): bool
    {
        $twoFa = $user->twoFactorAuth;
        return $twoFa && $twoFa->enabled;
    }
}
