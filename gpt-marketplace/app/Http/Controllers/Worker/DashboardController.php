<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\PtcAd;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\Gig;
use App\Models\Wallet;
use App\Models\AffiliateReferral;
use App\Models\AffiliateCommission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /**
     * Display worker dashboard.
     */
    public function index()
    {
        $user = Auth::user();

        // Get wallet with caching
        $wallet = Cache::remember("wallet_earning_{$user->id}", 300, function () use ($user) {
            return $user->earningWallet()->first();
        });

        // Dashboard statistics
        $stats = [
            'total_balance' => $wallet ? $wallet->balance : 0,
            'pending_balance' => $wallet ? $wallet->pending_balance : 0,
            'earned_today' => Cache::remember("earned_today_{$user->id}_".now()->format('Y-m-d'), 3600, function () use ($user) {
                return $user->transactions()
                    ->where('type', 'credit')
                    ->whereDate('created_at', today())
                    ->sum('amount');
            }),
            'pending_approvals' => TaskSubmission::where('user_id', $user->id)
                ->where('status', 'submitted')
                ->count(),
            'quality_score' => $user->quality_score ?? 100,
            'total_earned' => $user->total_earned ?? 0,
            'completed_tasks' => TaskSubmission::where('user_id', $user->id)
                ->where('status', 'approved')
                ->count(),
        ];

        // Recent submissions
        $recentSubmissions = TaskSubmission::with('task')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        // Active gigs
        $activeGigs = Gig::where('user_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->limit(5)
            ->get();

        // Referral stats
        $referralCount = AffiliateReferral::where('referrer_id', $user->id)->count();
        $referralEarnings = AffiliateCommission::where('referrer_id', $user->id)
            ->where('status', 'paid')
            ->sum('commission_amount');

        // Leaderboard (weekly top earners) - cached
        $leaderboard = Cache::remember('leaderboard_weekly', 3600, function () {
            return \App\Models\User::whereHas('transactions', function ($query) {
                $query->where('type', 'credit')
                    ->whereDate('created_at', '>=', now()->startOfWeek());
            })
            ->withSum(['transactions as weekly_earnings' => function ($query) {
                $query->selectRaw('SUM(amount)')
                    ->where('type', 'credit')
                    ->whereDate('created_at', '>=', now()->startOfWeek());
            }], 'amount')
            ->orderByDesc('weekly_earnings')
            ->limit(10)
            ->get(['id', 'name', 'username', 'avatar']);
        });

        return view('worker.dashboard', compact(
            'stats',
            'recentSubmissions',
            'activeGigs',
            'referralCount',
            'referralEarnings',
            'leaderboard'
        ));
    }
}
