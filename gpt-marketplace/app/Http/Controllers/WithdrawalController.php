<?php

namespace App\Http\Controllers;

use App\Models\Withdrawal;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    public function index()
    {
        $withdrawals = Withdrawal::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $wallet = Wallet::where('user_id', Auth::id())->where('type', 'earning')->first();
        $minAmount = setting('min_withdrawal_amount', 10);

        return view('wallet.withdrawals.index', compact('withdrawals', 'wallet', 'minAmount'));
    }

    public function create()
    {
        $wallet = Wallet::where('user_id', Auth::id())->where('type', 'earning')->first();
        $minAmount = setting('min_withdrawal_amount', 10);
        
        if (!$wallet || $wallet->balance < $minAmount) {
            return redirect()->route('withdrawals.index')
                ->with('error', "Minimum withdrawal amount is \${$minAmount}");
        }

        return view('wallet.withdrawals.create', compact('wallet', 'minAmount'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:' . setting('min_withdrawal_amount', 10),
            'method' => 'required|in:bkash,crypto',
            'account_number' => 'required|string|max:50',
            'account_name' => 'required|string|max:255',
            'crypto_address' => 'nullable|string|max:255',
            'crypto_network' => 'nullable|string|max:50',
        ]);

        $wallet = Wallet::where('user_id', Auth::id())->where('type', 'earning')->first();
        
        if ($wallet->balance < $request->amount) {
            return back()->withErrors(['amount' => 'Insufficient balance']);
        }

        DB::beginTransaction();
        try {
            // Deduct from wallet immediately (held in escrow during processing)
            $wallet->decrement('balance', $request->amount);

            $withdrawal = Withdrawal::create([
                'user_id' => Auth::id(),
                'wallet_id' => $wallet->id,
                'amount' => $request->amount,
                'method' => $request->method,
                'account_number' => $request->account_number,
                'account_name' => $request->account_name,
                'crypto_address' => $request->crypto_address,
                'crypto_network' => $request->crypto_network,
                'status' => 'pending',
            ]);

            Transaction::create([
                'user_id' => Auth::id(),
                'wallet_id' => $wallet->id,
                'type' => 'debit',
                'amount' => $request->amount,
                'description' => "Withdrawal request via {$request->method}",
                'reference' => 'WITHDRAW_' . strtoupper(uniqid()),
            ]);

            DB::commit();

            return redirect()->route('withdrawals.index')
                ->with('success', 'Withdrawal request submitted. Processing time: 24-48 hours.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(Withdrawal $withdrawal)
    {
        if ($withdrawal->user_id !== Auth::id()) {
            abort(403);
        }

        return view('wallet.withdrawals.show', compact('withdrawal'));
    }

    public function cancel(Withdrawal $withdrawal)
    {
        if ($withdrawal->user_id !== Auth::id()) {
            abort(403);
        }

        if ($withdrawal->status !== 'pending') {
            return back()->withErrors(['error' => 'Cannot cancel processed withdrawal']);
        }

        DB::beginTransaction();
        try {
            // Refund to wallet
            $wallet = Wallet::find($withdrawal->wallet_id);
            $wallet->increment('balance', $withdrawal->amount);

            $withdrawal->update(['status' => 'cancelled']);

            Transaction::create([
                'user_id' => Auth::id(),
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'amount' => $withdrawal->amount,
                'description' => 'Withdrawal cancelled',
                'reference' => 'WITHDRAW_CANCEL_' . strtoupper(uniqid()),
            ]);

            DB::commit();

            return back()->with('success', 'Withdrawal cancelled and funds refunded');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
