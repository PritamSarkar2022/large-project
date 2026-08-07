<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Dual Wallet System: Earning Wallet & Advertising Wallet
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['earning', 'advertising']);
            $table->decimal('balance', 12, 2)->default(0);
            $table->decimal('pending_balance', 12, 2)->default(0); // For offerwall holds
            $table->decimal('locked_balance', 12, 2)->default(0); // For escrow
            $table->timestamps();
            
            $table->unique(['user_id', 'type']);
            $table->index('type');
        });

        // All financial transactions
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('wallet_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('type', ['credit', 'debit']);
            $table->enum('category', [
                'ptc_reward',
                'task_reward',
                'offerwall_reward',
                'gig_payment',
                'affiliate_commission',
                'campaign_deposit',
                'campaign_refund',
                'withdrawal',
                'deposit',
                'escrow_lock',
                'escrow_release',
                'featured_job_fee',
                'site_commission'
            ]);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('description')->nullable();
            $table->string('reference_type')->nullable(); // Model type
            $table->unsignedBigInteger('reference_id')->nullable(); // Model ID
            $table->string('transaction_hash')->nullable(); // For crypto
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'category']);
            $table->index('created_at');
        });

        // Deposits
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('method', ['cryptomus', 'bkash', 'btc', 'trx', 'eth']);
            $table->decimal('amount', 12, 2);
            $table->decimal('fee', 12, 2)->default(0);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'expired']);
            $table->string('transaction_id')->nullable();
            $table->string('wallet_address')->nullable();
            $table->integer('confirmations')->default(0);
            $table->integer('required_confirmations')->default(3);
            $table->json('payment_data')->nullable(); // Gateway response
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index('method');
            $table->index('transaction_id');
        });

        // Withdrawals
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('method', ['bkash', 'btc', 'trx', 'eth']);
            $table->decimal('amount', 12, 2);
            $table->decimal('fee', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->enum('status', ['pending', 'processing', 'approved', 'rejected', 'completed']);
            $table->string('account_number')->nullable(); // bKash number or wallet address
            $table->string('account_name')->nullable();
            $table->string('transaction_hash')->nullable();
            $table->text('admin_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('deposits');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('wallets');
    }
};
