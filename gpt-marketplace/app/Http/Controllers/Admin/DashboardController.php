<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\PtcAd;
use App\Models\Task;
use App\Models\Deposit;
use App\Models\Withdrawal;
use App\Models\IdentityVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display admin dashboard.
     */
    public function index()
    {
        // Platform statistics with caching
        $stats = Cache::remember('admin_dashboard_stats', 300, function () {
            return [
                'total_users' => User::count(),
                'total_workers' => User::role('worker')->count(),
                'total_advertisers' => User::role('advertiser')->count(),
                'total_earnings' => Wallet::sum('balance'),
                'pending_withdrawals' => Withdrawal::where('status', 'pending')->sum('amount'),
                'pending_deposits' => Deposit::where('status', 'pending')->sum('amount'),
                'active_campaigns' => PtcAd::where('status', 'active')->count(),
                'pending_campaigns' => PtcAd::where('status', 'pending_review')->count(),
                'pending_verifications' => IdentityVerification::where('status', 'pending')->count(),
                'frozen_accounts' => User::where('is_frozen', true)->count(),
                'site_commission_today' => Transaction::where('type', 'commission')
                    ->whereDate('created_at', today())
                    ->sum('amount'),
                'site_commission_month' => Transaction::where('type', 'commission')
                    ->whereMonth('created_at', now()->month)
                    ->sum('amount'),
            ];
        });

        // Recent activities
        $recentUsers = User::latest()->limit(5)->get(['id', 'name', 'email', 'created_at']);
        
        $recentDeposits = Deposit::with('user')
            ->latest()
            ->limit(5)
            ->get();

        $recentWithdrawals = Withdrawal::with('user')
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        // Fraud alerts (cached)
        $fraudAlerts = Cache::remember('fraud_alerts', 600, function () {
            return \App\Models\IpLog::where(function ($query) {
                $query->where('is_proxy', true)
                    ->orWhere('is_vpn', true)
                    ->orWhere('is_tor', true)
                    ->orWhere('threat_level', 'high');
            })
            ->with('user')
            ->latest()
            ->limit(10)
            ->get();
        });

        // Revenue chart data (last 7 days)
        $revenueData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $revenueData[$date] = Transaction::where('type', 'commission')
                ->whereDate('created_at', $date)
                ->sum('amount');
        }

        return view('admin.dashboard', compact(
            'stats',
            'recentUsers',
            'recentDeposits',
            'recentWithdrawals',
            'fraudAlerts',
            'revenueData'
        ));
    }
}
