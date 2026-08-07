<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WithdrawalController extends Controller
{
    public function index(Request $request)
    {
        $query = Withdrawal::with(['user', 'wallet']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('method', $request->method);
        }

        $withdrawals = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.withdrawals.index', compact('withdrawals'));
    }

    public function show(Withdrawal $withdrawal)
    {
        $withdrawal->load(['user', 'wallet']);
        return view('admin.withdrawals.show', compact('withdrawal'));
    }

    public function approve(Withdrawal $withdrawal)
    {
        DB::beginTransaction();
        try {
            // Verify withdrawal is still pending
            if ($withdrawal->status !== 'pending') {
                throw new \Exception('Withdrawal already processed');
            }

            // Mark as approved/processing
            $withdrawal->update(['status' => 'approved']);

            // In real scenario, admin would manually process payment here
            // Then mark as completed after confirmation

            DB::commit();
            return back()->with('success', 'Withdrawal approved. Process payment manually.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function complete(Withdrawal $withdrawal)
    {
        DB::beginTransaction();
        try {
            if ($withdrawal->status !== 'approved') {
                throw new \Exception('Withdrawal must be approved first');
            }

            $withdrawal->update([
                'status' => 'completed',
                'processed_at' => now(),
                'processed_by' => auth()->id(),
            ]);

            DB::commit();
            return back()->with('success', 'Withdrawal marked as completed');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function reject(Request $request, Withdrawal $withdrawal)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            if ($withdrawal->status !== 'pending') {
                throw new \Exception('Withdrawal already processed');
            }

            // Refund to wallet
            $wallet = Wallet::find($withdrawal->wallet_id);
            $wallet->increment('balance', $withdrawal->amount);

            $withdrawal->update([
                'status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
                'processed_at' => now(),
                'processed_by' => auth()->id(),
            ]);

            // Log transaction
            Transaction::create([
                'user_id' => $withdrawal->user_id,
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'amount' => $withdrawal->amount,
                'description' => "Withdrawal rejected: {$request->rejection_reason}",
                'reference' => 'WITHDRAW_REFUND_' . strtoupper(uniqid()),
            ]);

            DB::commit();
            return back()->with('success', 'Withdrawal rejected and funds refunded');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
