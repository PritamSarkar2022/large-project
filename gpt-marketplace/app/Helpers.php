<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Get setting value by key with caching
 */
if (!function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        $settings = Cache::remember('settings', 3600, function () {
            return Setting::all()->pluck('value', 'key')->toArray();
        });

        $value = $settings[$key] ?? $default;
        
        // Convert boolean strings
        if ($value === '1') return true;
        if ($value === '0') return false;
        
        return $value;
    }
}

/**
 * SEO Helper
 */
if (!function_exists('seo')) {
    function seo()
    {
        return app(\App\Services\SeoService::class);
    }
}
