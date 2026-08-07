<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IpLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ip_address',
        'country',
        'country_code',
        'region',
        'city',
        'isp',
        'timezone',
        'latitude',
        'longitude',
        'is_proxy',
        'is_vpn',
        'is_tor',
        'is_hosting',
        'threat_level',
    ];

    protected function casts(): array
    {
        return [
            'is_proxy' => 'boolean',
            'is_vpn' => 'boolean',
            'is_tor' => 'boolean',
            'is_hosting' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Log IP and fetch geolocation data from free API.
     */
    public static function logUserIp($userId, $ipAddress)
    {
        // Skip localhost
        if (in_array($ipAddress, ['127.0.0.1', '::1', 'localhost'])) {
            return null;
        }

        $geoData = self::fetchGeolocation($ipAddress);
        
        $log = self::create([
            'user_id' => $userId,
            'ip_address' => $ipAddress,
            ...$geoData,
        ]);

        return $log;
    }

    /**
     * Fetch geolocation from free ip-api.com (no API key required).
     */
    public static function fetchGeolocation($ipAddress)
    {
        $defaultData = [
            'country' => null,
            'country_code' => null,
            'region' => null,
            'city' => null,
            'isp' => null,
            'timezone' => null,
            'latitude' => null,
            'longitude' => null,
            'is_proxy' => false,
            'is_vpn' => false,
            'is_tor' => false,
            'is_hosting' => false,
            'threat_level' => 'low',
        ];

        try {
            $url = config('app.ip_api_url', 'http://ip-api.com/json/') . $ipAddress;
            $response = file_get_contents($url);
            
            if ($response) {
                $data = json_decode($response, true);
                
                if ($data && isset($data['status']) && $data['status'] === 'success') {
                    return [
                        'country' => $data['country'] ?? null,
                        'country_code' => $data['countryCode'] ?? null,
                        'region' => $data['regionName'] ?? null,
                        'city' => $data['city'] ?? null,
                        'isp' => $data['isp'] ?? null,
                        'timezone' => $data['timezone'] ?? null,
                        'latitude' => $data['lat'] ?? null,
                        'longitude' => $data['lon'] ?? null,
                        'is_proxy' => $data['proxy'] ?? false,
                        'is_vpn' => $data['proxy'] ?? false,
                        'is_hosting' => $data['hosting'] ?? false,
                        'threat_level' => self::assessThreatLevel($data),
                    ];
                }
            }
        } catch (\Exception $e) {
            // Log error but don't fail
            \Log::error('IP Geolocation failed: ' . $e->getMessage());
        }

        return $defaultData;
    }

    /**
     * Assess threat level based on IP data.
     */
    private static function assessThreatLevel($data)
    {
        if (!empty($data['proxy']) || !empty($data['tor']) || !empty($data['hosting'])) {
            return 'high';
        }
        return 'low';
    }
}
