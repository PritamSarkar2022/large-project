<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepositController extends Controller
{
    public function index(Request $request)
    {
        $query = Deposit::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('method')) {
            $query->where('method', $request->method);
        }

        $deposits = $query->paginate(20);

        return view('admin.deposits.index', compact('deposits'));
    }

    public function show(Deposit $deposit)
    {
        $deposit->load('user');
        return view('admin.deposits.show', compact('deposit'));
    }

    public function approve(Deposit $deposit)
    {
        if ($deposit->status !== 'pending') {
            return back()->with('error', 'Deposit already processed.');
        }

        DB::beginTransaction();
        try {
            $deposit->update(['status' => 'approved']);

            // Credit user's wallet based on deposit type
            if ($deposit->user) {
                $wallet = $deposit->user->wallets()->where('type', $deposit->wallet_type)->first();
                if ($wallet) {
                    $wallet->increment('balance', $deposit->amount);
                    
                    // Log transaction
                    $wallet->transactions()->create([
                        'type' => 'deposit',
                        'amount' => $deposit->amount,
                        'description' => "Deposit approved via {$deposit->method}",
                        'reference_id' => $deposit->id,
                        'reference_type' => Deposit::class,
                    ]);
                }
            }

            DB::commit();
            return back()->with('success', 'Deposit approved successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to approve deposit: ' . $e->getMessage());
        }
    }

    public function reject(Deposit $deposit, Request $request)
    {
        if ($deposit->status !== 'pending') {
            return back()->with('error', 'Deposit already processed.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $deposit->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('success', 'Deposit rejected.');
    }
}
