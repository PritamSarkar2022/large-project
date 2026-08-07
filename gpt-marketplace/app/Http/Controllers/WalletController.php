<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use App\Models\Transaction;
use App\Models\CryptoDeposit;
use App\Services\CryptoPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function index()
    {
        $earningWallet = Wallet::where('user_id', Auth::id())->where('type', 'earning')->first();
        $advertisingWallet = Wallet::where('user_id', Auth::id())->where('type', 'advertising')->first();

        $transactions = Transaction::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        return view('wallet.index', compact('earningWallet', 'advertisingWallet', 'transactions'));
    }

    public function transfer(Request $request)
    {
        $request->validate([
            'from_type' => 'required|in:earning,advertising',
            'to_type' => 'required|in:earning,advertising',
            'amount' => 'required|numeric|min:0.01',
        ]);

        if ($request->from_type === $request->to_type) {
            return back()->withErrors(['error' => 'Cannot transfer to same wallet type']);
        }

        DB::beginTransaction();
        try {
            $fromWallet = Wallet::where('user_id', Auth::id())
                ->where('type', $request->from_type)->first();
            $toWallet = Wallet::where('user_id', Auth::id())
                ->where('type', $request->to_type)->first();

            if ($fromWallet->balance < $request->amount) {
                throw new \Exception('Insufficient balance');
            }

            // Deduct from source
            $fromWallet->decrement('balance', $request->amount);

            // Add to destination
            $toWallet->increment('balance', $request->amount);

            // Log transaction
            Transaction::create([
                'user_id' => Auth::id(),
                'wallet_id' => $fromWallet->id,
                'type' => 'transfer_out',
                'amount' => $request->amount,
                'description' => "Transfer to {$request->to_type} wallet",
                'reference' => 'TRANSFER_' . strtoupper(uniqid()),
            ]);

            Transaction::create([
                'user_id' => Auth::id(),
                'wallet_id' => $toWallet->id,
                'type' => 'transfer_in',
                'amount' => $request->amount,
                'description' => "Transfer from {$request->from_type} wallet",
                'reference' => 'TRANSFER_' . strtoupper(uniqid()),
            ]);

            DB::commit();

            return back()->with('success', 'Transfer completed successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function transactions()
    {
        $transactions = Transaction::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        return view('wallet.transactions', compact('transactions'));
    }
}
