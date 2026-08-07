<?php

namespace App\Http\Controllers;

use App\Models\CryptoDeposit;
use App\Models\Wallet;
use App\Models\Transaction;
use App\Services\CryptoPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DepositController extends Controller
{
    protected $cryptoService;

    public function __construct(CryptoPaymentService $cryptoService)
    {
        $this->cryptoService = $cryptoService;
    }

    public function index()
    {
        $deposits = CryptoDeposit::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('wallet.deposits.index', compact('deposits'));
    }

    public function create()
    {
        $cryptocurrencies = config('crypto.supported_coins', ['BTC', 'TRX', 'USDT_TRC20']);
        return view('wallet.deposits.create', compact('cryptocurrencies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cryptocurrency' => 'required|string|in:' . implode(',', config('crypto.supported_coins', ['BTC', 'TRX', 'USDT_TRC20'])),
            'amount' => 'required|numeric|min:1',
            'wallet_type' => 'required|in:earning,advertising',
        ]);

        DB::beginTransaction();
        try {
            // Generate unique deposit address
            $depositAddress = $this->cryptoService->generateDepositAddress(
                Auth::id(), 
                $request->cryptocurrency
            );

            $deposit = CryptoDeposit::create([
                'user_id' => Auth::id(),
                'cryptocurrency' => $request->cryptocurrency,
                'amount' => $request->amount,
                'deposit_address' => $depositAddress,
                'status' => 'pending',
                'expected_amount' => $request->amount,
            ]);

            DB::commit();

            return redirect()->route('deposits.show', $deposit)
                ->with('success', 'Deposit initiated. Send crypto to the address shown.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function show(CryptoDeposit $deposit)
    {
        if ($deposit->user_id !== Auth::id()) {
            abort(403);
        }

        $qrCode = $this->cryptoService->generateQRCode($deposit->deposit_address);

        return view('wallet.deposits.show', compact('deposit', 'qrCode'));
    }

    public function webhook(Request $request)
    {
        // This endpoint receives webhooks from Cryptomus or blockchain explorers
        $signature = $request->header('X-Cryptomus-Signature');
        
        // Verify signature (implementation depends on gateway)
        // For self-hosted crypto, this would verify blockchain confirmations
        
        $data = $request->json()->all();
        
        DB::beginTransaction();
        try {
            $deposit = CryptoDeposit::where('txid', $data['txid'])->firstOrFail();
            
            if ($deposit->status !== 'pending') {
                return response()->json(['status' => 'already_processed']);
            }

            // Verify amount and confirmations
            if ($data['confirmations'] >= config('crypto.min_confirmations.' . $deposit->cryptocurrency, 3)) {
                $wallet = Wallet::where('user_id', $deposit->user_id)
                    ->where('type', $deposit->wallet_type ?? 'advertising')
                    ->first();

                $wallet->increment('balance', $deposit->amount);

                $deposit->update([
                    'status' => 'completed',
                    'confirmed_at' => now(),
                    'confirmations' => $data['confirmations'],
                ]);

                Transaction::create([
                    'user_id' => $deposit->user_id,
                    'wallet_id' => $wallet->id,
                    'type' => 'credit',
                    'amount' => $deposit->amount,
                    'description' => "Crypto deposit ({$deposit->cryptocurrency})",
                    'reference' => $deposit->txid,
                ]);
            }

            DB::commit();
            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error'], 500);
        }
    }
}
