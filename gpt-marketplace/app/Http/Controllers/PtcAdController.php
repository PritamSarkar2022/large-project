<?php

namespace App\Http\Controllers;

use App\Models\PtcAd;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PtcAdController extends Controller
{
    public function index()
    {
        $ads = Cache::remember('ptc_ads_available', 300, function () {
            return PtcAd::where('status', 'active')
                ->where('remaining_views', '>', 0)
                ->whereDoesntHave('clicks', function ($q) {
                    $q->where('user_id', Auth::id())
                      ->whereDate('created_at', today());
                })
                ->orderBy('reward', 'desc')
                ->paginate(20);
        });

        return view('worker.ptc-ads.index', compact('ads'));
    }

    public function show(PtcAd $ad)
    {
        if ($ad->status !== 'active' || $ad->remaining_views <= 0) {
            abort(404);
        }

        // Check if already clicked today
        $alreadyClicked = $ad->clicks()
            ->where('user_id', Auth::id())
            ->whereDate('created_at', today())
            ->exists();

        if ($alreadyClicked) {
            return redirect()->route('ptc-ads.index')
                ->with('error', 'You have already viewed this ad today.');
        }

        return view('worker.ptc-ads.show', compact('ad'));
    }

    public function complete(Request $request, PtcAd $ad)
    {
        $request->validate([
            'duration' => 'required|integer|min:1',
            'visibility_validated' => 'required|boolean',
        ]);

        if (!$request->visibility_validated) {
            return response()->json(['error' => 'Page visibility check failed. Keep the tab active.'], 400);
        }

        if ($ad->duration != $request->duration) {
            return response()->json(['error' => 'Invalid duration'], 400);
        }

        // Credit worker
        $wallet = Wallet::where('user_id', Auth::id())->where('type', 'earning')->first();
        $wallet->increment('balance', $ad->reward);

        // Deduct from advertiser
        $advertiserWallet = Wallet::where('user_id', $ad->user_id)->where('type', 'advertising')->first();
        $advertiserWallet->decrement('balance', $ad->reward);

        // Log click
        $ad->clicks()->create([
            'user_id' => Auth::id(),
            'reward' => $ad->reward,
            'ip_address' => $request->ip(),
        ]);

        // Update remaining views
        $ad->decrement('remaining_views');

        // Clear cache
        Cache::forget('ptc_ads_available');

        return response()->json(['success' => true, 'balance' => $wallet->balance]);
    }
}
