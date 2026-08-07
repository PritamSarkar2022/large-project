<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\Wallet;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Crypto Payment Service using FREE public blockchain APIs
 * No paid API keys required - uses public RPC nodes
 */
class CryptoPaymentService
{
    /**
     * Generate unique deposit address (HD Wallet simulation)
     * In production, you would use a proper HD wallet library
     */
    public function generateDepositAddress($userId, $currency)
    {
        // For self-hosted solution, we generate a unique identifier
        // and map it to a master wallet address with memo/tag
        $uniqueId = hash('sha256', $userId . '-' . time() . '-' . rand());
        
        return [
            'address' => $this->getMasterWalletAddress($currency),
            'memo' => substr($uniqueId, 0, 8), // Use as payment identifier
            'currency' => $currency,
        ];
    }

    /**
     * Get master wallet address for each currency
     * These should be configured in .env or database
     */
    private function getMasterWalletAddress($currency)
    {
        $addresses = config('crypto.wallet_addresses', []);
        return $addresses[$currency] ?? null;
    }

    /**
     * Check BTC balance using free Blockstream API
     */
    public function checkBtcConfirmations($txHash)
    {
        try {
            $url = config('app.btc_rpc_url', 'https://blockstream.info/api') . '/tx/' . $txHash;
            $response = Http::get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Get block height of transaction
                $txBlockHeight = $data['status']['block_height'] ?? null;
                
                if ($txBlockHeight) {
                    // Get current block height
                    $currentBlockUrl = config('app.btc_rpc_url', 'https://blockstream.info/api') . '/blocks/tip/height';
                    $currentBlockResponse = Http::get($currentBlockUrl);
                    $currentHeight = (int) $currentBlockResponse->body();
                    
                    $confirmations = max(0, $currentHeight - $txBlockHeight);
                    
                    return [
                        'confirmed' => $confirmations >= 3,
                        'confirmations' => $confirmations,
                    ];
                }
            }
        } catch (\Exception $e) {
            Log::error('BTC confirmation check failed: ' . $e->getMessage());
        }

        return ['confirmed' => false, 'confirmations' => 0];
    }

    /**
     * Check TRX balance using free TronGrid API
     */
    public function checkTrxConfirmations($txHash)
    {
        try {
            $url = config('app.trx_rpc_url', 'https://api.trongrid.io') . '/v1/transactions/' . $txHash;
            $response = Http::withHeaders([
                'TRON-PRO-API-KEY' => config('crypto.trongrid_api_key', ''), // Free tier available
            ])->get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Tron transactions are instant, check if exists and success
                if (isset($data['success']) && $data['success']) {
                    return [
                        'confirmed' => true,
                        'confirmations' => 100, // Tron is considered final quickly
                    ];
                }
            }
        } catch (\Exception $e) {
            Log::error('TRX confirmation check failed: ' . $e->getMessage());
        }

        return ['confirmed' => false, 'confirmations' => 0];
    }

    /**
     * Check ETH balance using free Cloudflare Ethereum API
     */
    public function checkEthConfirmations($txHash)
    {
        try {
            $url = config('app.eth_rpc_url', 'https://cloudflare-eth.com');
            
            $response = Http::post($url, [
                'jsonrpc' => '2.0',
                'method' => 'eth_getTransactionReceipt',
                'params' => [$txHash],
                'id' => 1,
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                $receipt = $data['result'] ?? null;
                
                if ($receipt && isset($receipt['blockNumber'])) {
                    // Get current block
                    $currentBlockResponse = Http::post($url, [
                        'jsonrpc' => '2.0',
                        'method' => 'eth_blockNumber',
                        'params' => [],
                        'id' => 1,
                    ]);
                    
                    $currentBlock = hexdec($currentBlockResponse->json('result') ?? '0x0');
                    $txBlock = hexdec($receipt['blockNumber']);
                    $confirmations = max(0, $currentBlock - $txBlock);
                    
                    return [
                        'confirmed' => $confirmations >= 12, // ETH standard
                        'confirmations' => $confirmations,
                    ];
                }
            }
        } catch (\Exception $e) {
            Log::error('ETH confirmation check failed: ' . $e->getMessage());
        }

        return ['confirmed' => false, 'confirmations' => 0];
    }

    /**
     * Process deposit after confirmations
     */
    public function processDeposit(Deposit $deposit)
    {
        $confirmations = $this->getConfirmations($deposit->method, $deposit->transaction_id);
        
        $deposit->update(['confirmations' => $confirmations['confirmations']]);
        
        if ($confirmations['confirmed']) {
            $deposit->update(['status' => 'completed']);
            
            // Credit user's wallet
            $wallet = Wallet::firstOrCreate([
                'user_id' => $deposit->user_id,
                'type' => 'advertising',
            ]);
            
            $wallet->credit(
                $deposit->amount - $deposit->fee,
                'deposit',
                "Crypto deposit via {$deposit->method}",
                Deposit::class,
                $deposit->id
            );
            
            return true;
        }
        
        return false;
    }

    /**
     * Get confirmations based on currency
     */
    private function getConfirmations($method, $txHash)
    {
        return match($method) {
            'btc' => $this->checkBtcConfirmations($txHash),
            'trx' => $this->checkTrxConfirmations($txHash),
            'eth' => $this->checkEthConfirmations($txHash),
            default => ['confirmed' => false, 'confirmations' => 0],
        };
    }
}
