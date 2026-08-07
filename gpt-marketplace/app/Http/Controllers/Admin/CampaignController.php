<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CampaignController extends Controller
{
    public function index(Request $request)
    {
        $query = Campaign::with(['user', 'category']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $campaigns = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.campaigns.index', compact('campaigns'));
    }

    public function show(Campaign $campaign)
    {
        $campaign->load(['user', 'category', 'submissions.user']);
        return view('admin.campaigns.show', compact('campaign'));
    }

    public function approve(Campaign $campaign)
    {
        $campaign->update(['status' => 'active']);
        Cache::forget('tasks_available_*');
        
        return back()->with('success', 'Campaign approved and activated');
    }

    public function reject(Request $request, Campaign $campaign)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        // Return funds to advertiser
        if ($campaign->escrow_balance > 0) {
            $wallet = \App\Models\Wallet::where('user_id', $campaign->user_id)
                ->where('type', 'advertising')
                ->first();
            
            if ($wallet) {
                $wallet->increment('balance', $campaign->escrow_balance);
                $wallet->decrement('escrow_balance', $campaign->escrow_balance);
            }
        }

        $campaign->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('success', 'Campaign rejected');
    }

    public function applyDiscount(Request $request, Campaign $campaign)
    {
        $request->validate([
            'discount_percent' => 'required|numeric|min:1|max:100',
        ]);

        $originalPrice = $campaign->price_per_task;
        $discountedPrice = $originalPrice * (1 - ($request->discount_percent / 100));

        $campaign->update([
            'price_per_task' => round($discountedPrice, 2),
        ]);

        return back()->with('success', "Discount of {$request->discount_percent}% applied");
    }
}
