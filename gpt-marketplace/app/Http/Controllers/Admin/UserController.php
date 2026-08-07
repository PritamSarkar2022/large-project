<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['roles', 'wallets']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('username', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'frozen') {
                $query->where('is_frozen', true);
            } elseif ($request->status === 'verified') {
                $query->where('is_verified', true);
            } elseif ($request->status === 'banned') {
                $query->where('is_banned', true);
            }
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->load(['roles', 'wallets', 'loginLogs']);
        
        $loginLogs = LoginLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(50);

        $transactions = DB::table('transactions')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(30);

        return view('admin.users.show', compact('user', 'loginLogs', 'transactions'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'username' => 'nullable|string|max:50|unique:users,username,' . $user->id,
            'is_verified' => 'boolean',
            'is_frozen' => 'boolean',
            'is_banned' => 'boolean',
            'ban_reason' => 'nullable|string|max:500',
        ]);

        $user->update($request->except(['password']));

        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
            $user->save();
        }

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'User updated successfully');
    }

    public function adjustBalance(Request $request, User $user)
    {
        $request->validate([
            'wallet_type' => 'required|in:earning,advertising',
            'action' => 'required|in:add,deduct',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:500',
        ]);

        $wallet = Wallet::where('user_id', $user->id)
            ->where('type', $request->wallet_type)
            ->first();

        if (!$wallet) {
            return back()->withErrors(['error' => 'Wallet not found']);
        }

        if ($request->action === 'add') {
            $wallet->increment('balance', $request->amount);
        } else {
            if ($wallet->balance < $request->amount) {
                return back()->withErrors(['error' => 'Insufficient balance']);
            }
            $wallet->decrement('balance', $request->amount);
        }

        // Log transaction
        DB::table('transactions')->insert([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'type' => $request->action === 'add' ? 'credit' : 'debit',
            'amount' => $request->amount,
            'description' => "Admin adjustment: {$request->reason}",
            'reference' => 'ADMIN_' . strtoupper(uniqid()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Balance adjusted successfully');
    }

    public function freeze(User $user)
    {
        $user->update(['is_frozen' => true]);
        return back()->with('success', 'User account frozen');
    }

    public function unfreeze(User $user)
    {
        $user->update(['is_frozen' => false]);
        return back()->with('success', 'User account unfrozen');
    }

    public function ban(Request $request, User $user)
    {
        $user->update([
            'is_banned' => true,
            'ban_reason' => $request->ban_reason ?? 'Violated terms of service',
        ]);
        return back()->with('success', 'User banned');
    }

    public function unban(User $user)
    {
        $user->update([
            'is_banned' => false,
            'ban_reason' => null,
        ]);
        return back()->with('success', 'User unbanned');
    }
}
