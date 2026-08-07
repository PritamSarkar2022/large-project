<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\IpLog;
use App\Models\User;

class TrackUserIp
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            $ipAddress = $request->ip();
            
            // Log IP with geolocation
            IpLog::logUserIp($request->user()->id, $ipAddress);
            
            // Check for country mismatch (fraud prevention)
            $this->checkCountryMismatch($request->user(), $ipAddress);
        }

        return $next($request);
    }

    /**
     * Check if user is logging in from different country than registration.
     */
    private function checkCountryMismatch(User $user, $ipAddress)
    {
        // Skip localhost
        if (in_array($ipAddress, ['127.0.0.1', '::1', 'localhost'])) {
            return;
        }

        try {
            $url = config('app.ip_api_url', 'http://ip-api.com/json/') . $ipAddress;
            $response = file_get_contents($url);
            
            if ($response) {
                $data = json_decode($response, true);
                
                if ($data && isset($data['status']) && $data['status'] === 'success') {
                    $currentCountry = $data['countryCode'] ?? null;
                    
                    // Compare with registration country
                    if ($currentCountry && $currentCountry !== $user->registration_country) {
                        // Auto-freeze account for security
                        $user->update([
                            'is_frozen' => true,
                            'freeze_reason' => "Login from different country: {$currentCountry}. Registration country: {$user->registration_country}. Please contact support.",
                        ]);
                        
                        // Log the security event
                        \Log::warning("Account frozen - Country mismatch", [
                            'user_id' => $user->id,
                            'email' => $user->email,
                            'registration_country' => $user->registration_country,
                            'login_country' => $currentCountry,
                            'ip' => $ipAddress,
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error('Country check failed: ' . $e->getMessage());
        }
    }
}
