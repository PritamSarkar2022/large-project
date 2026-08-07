<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SiteSetting;

class SiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General Settings
            ['key' => 'site_name', 'value' => 'GigMarket Pro', 'type' => 'text', 'group' => 'general'],
            ['key' => 'site_tagline', 'value' => 'Your Premium Micro-Job & Freelance Marketplace', 'type' => 'text', 'group' => 'general'],
            ['key' => 'site_description', 'value' => 'Connect with talented freelancers and complete micro-tasks efficiently.', 'type' => 'textarea', 'group' => 'general'],
            ['key' => 'admin_email', 'value' => 'admin@marketplace.com', 'type' => 'email', 'group' => 'general'],
            
            // Financial Settings
            ['key' => 'site_commission_percentage', 'value' => '15', 'type' => 'number', 'group' => 'financial'],
            ['key' => 'minimum_withdrawal_amount', 'value' => '10.00', 'type' => 'decimal', 'group' => 'financial'],
            ['key' => 'withdrawal_processing_hours', 'value' => '24', 'type' => 'number', 'group' => 'financial'],
            ['key' => 'offerwall_hold_days', 'value' => '30', 'type' => 'number', 'group' => 'financial'],
            
            // Feature Toggles
            ['key' => 'enable_crypto_deposits', 'value' => '1', 'type' => 'boolean', 'group' => 'features'],
            ['key' => 'enable_bkash_deposits', 'value' => '1', 'type' => 'boolean', 'group' => 'features'],
            ['key' => 'enable_offerwalls', 'value' => '1', 'type' => 'boolean', 'group' => 'features'],
            ['key' => 'enable_affiliate_system', 'value' => '1', 'type' => 'boolean', 'group' => 'features'],
            ['key' => 'affiliate_commission_percentage', 'value' => '10', 'type' => 'number', 'group' => 'features'],
            
            // Security Settings
            ['key' => 'require_email_verification', 'value' => '1', 'type' => 'boolean', 'group' => 'security'],
            ['key' => 'require_2fa_for_admin', 'value' => '1', 'type' => 'boolean', 'group' => 'security'],
            ['key' => 'enable_geolocation_freeze', 'value' => '1', 'type' => 'boolean', 'group' => 'security'],
            ['key' => 'min_quality_score_threshold', 'value' => '80', 'type' => 'number', 'group' => 'security'],
            
            // Appearance
            ['key' => 'primary_color', 'value' => '#3B82F6', 'type' => 'color', 'group' => 'appearance'],
            ['key' => 'secondary_color', 'value' => '#10B981', 'type' => 'color', 'group' => 'appearance'],
            ['key' => 'default_theme', 'value' => 'light', 'type' => 'select', 'group' => 'appearance'],
        ];

        foreach ($settings as $setting) {
            SiteSetting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
