<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\CampaignCategory;
use App\Models\PtcAd;
use App\Models\Task;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /**
     * Display advertiser dashboard.
     */
    public function index()
    {
        $user = Auth::user();

        // Get advertising wallet with caching
        $wallet = Cache::remember("wallet_advertising_{$user->id}", 300, function () use ($user) {
            return $user->advertisingWallet()->first();
        });

        // Dashboard statistics
        $stats = [
            'ad_balance' => $wallet ? $wallet->balance : 0,
            'total_spent' => $user->total_spent ?? 0,
            'active_campaigns' => PtcAd::where('user_id', $user->id)
                ->where('status', 'active')
                ->count(),
            'pending_campaigns' => PtcAd::where('user_id', $user->id)
                ->where('status', 'pending_review')
                ->count(),
            'completed_tasks' => Task::where('user_id', $user->id)
                ->where('status', 'completed')
                ->count(),
            'pending_submissions' => \App\Models\TaskSubmission::whereIn('task_id', function ($query) use ($user) {
                $query->select('id')->from('tasks')->where('user_id', $user->id);
            })
            ->where('status', 'submitted')
            ->count(),
        ];

        // Recent campaigns
        $recentCampaigns = PtcAd::with('category')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        // Tasks needing review
        $tasksNeedingReview = Task::where('user_id', $user->id)
            ->whereHas('submissions', function ($query) {
                $query->where('status', 'submitted');
            })
            ->withCount(['submissions as pending_submissions' => function ($query) {
                $query->where('status', 'submitted');
            }])
            ->latest()
            ->limit(5)
            ->get();

        // Campaign categories for quick creation
        $categories = Cache::remember('campaign_categories_active', 86400, function () {
            return CampaignCategory::where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        });

        return view('advertiser.dashboard', compact(
            'stats',
            'recentCampaigns',
            'tasksNeedingReview',
            'categories'
        ));
    }
}
