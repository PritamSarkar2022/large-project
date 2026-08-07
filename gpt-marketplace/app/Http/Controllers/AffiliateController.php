<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AffiliateController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $referralLink = route('register', ['ref' => $user->username]);
        
        $stats = [
            'total_referrals' => User::where('referrer_id', $user->id)->count(),
            'active_referrals' => User::where('referrer_id', $user->id)
                ->whereHas('wallets', function ($q) {
                    $q->where('balance', '>', 0);
                })->count(),
            'total_earnings' => Transaction::where('user_id', $user->id)
                ->where('description', 'like', '%Referral commission%')
                ->sum('amount'),
            'pending_commissions' => 0, // Calculate from referrals pending earnings
        ];

        $referrals = User::where('referrer_id', $user->id)
            ->with(['wallets'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $commissionHistory = Transaction::where('user_id', $user->id)
            ->where('description', 'like', '%Referral commission%')
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        return view('affiliate.index', compact('referralLink', 'stats', 'referrals', 'commissionHistory'));
    }

    public function registerWithReferral($username)
    {
        $referrer = User::where('username', $username)->firstOrFail();
        session(['referrer_id' => $referrer->id]);
        
        return redirect()->route('register');
    }

    public function processReferralCommission(User $referredUser, $commissionAmount)
    {
        if (!$referredUser->referrer_id) {
            return;
        }

        $referrer = User::find($referredUser->referrer_id);
        if (!$referrer) {
            return;
        }

        $commissionPercent = setting('referral_commission_percent', 10);
        $commission = $commissionAmount * ($commissionPercent / 100);

        $wallet = Wallet::where('user_id', $referrer->id)->where('type', 'earning')->first();
        
        if ($wallet) {
            $wallet->increment('balance', $commission);

            Transaction::create([
                'user_id' => $referrer->id,
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'amount' => $commission,
                'description' => "Referral commission from {$referredUser->username}",
                'reference' => 'REF_' . strtoupper(uniqid()),
            ]);
        }
    }
}
