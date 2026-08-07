<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $categories = Category::all();
        
        return view('admin.settings.index', compact('settings', 'categories'));
    }

    public function update(Request $request)
    {
        $settings = [
            'site_name' => 'required|string|max:255',
            'site_tagline' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'site_commission_percent' => 'required|numeric|min:0|max:100',
            'min_withdrawal_amount' => 'required|numeric|min:1',
            'withdrawal_hold_days' => 'required|integer|min:1|max:30',
            'featured_campaign_fee' => 'required|numeric|min:0',
            'featured_gig_fee' => 'required|numeric|min:0',
            'enable_registration' => 'boolean',
            'enable_deposits' => 'boolean',
            'enable_withdrawals' => 'boolean',
            'cryptomus_api_key' => 'nullable|string',
            'cryptomus_merchant_id' => 'nullable|string',
            'bkash_app_key' => 'nullable|string',
            'bkash_app_secret' => 'nullable|string',
            'bkash_username' => 'nullable|string',
            'bkash_password' => 'nullable|string',
            'primary_color' => 'nullable|string|max:7',
            'secondary_color' => 'nullable|string|max:7',
            'dark_mode_enabled' => 'boolean',
        ];

        $validated = $request->validate($settings);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : $value]
            );
        }

        // Clear settings cache
        Cache::forget('settings');

        return back()->with('success', 'Settings updated successfully');
    }

    public function updateCategoryPrices(Request $request)
    {
        $request->validate([
            'categories' => 'required|array',
            'categories.*.min_price' => 'required|numeric|min:0',
            'categories.*.max_price' => 'required|numeric|gt:categories.*.min_price',
        ]);

        foreach ($request->categories as $id => $data) {
            Category::where('id', $id)->update([
                'min_price' => $data['min_price'],
                'max_price' => $data['max_price'],
            ]);
        }

        Cache::forget('categories');

        return back()->with('success', 'Category prices updated');
    }

    public function toggleGateway(Request $request, $gateway)
    {
        Setting::updateOrCreate(
            ['key' => "gateway_{$gateway}_enabled"],
            ['value' => $request->enabled ? '1' : '0']
        );

        Cache::forget('settings');

        return back()->with('success', 'Gateway status updated');
    }
}
