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
        // Worker Gigs (Marketplace Services)
        Schema::create('gigs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained()->onDelete('set null');
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->text('deliverables');
            $table->decimal('price', 10, 2);
            $table->integer('delivery_days')->default(3);
            $table->enum('status', ['draft', 'active', 'paused', 'suspended'])->default('draft');
            $table->integer('views')->default(0);
            $table->integer('orders_count')->default(0);
            $table->decimal('average_rating', 3, 2)->default(0);
            $table->json('images')->nullable(); // Array of image paths
            $table->json('packages')->nullable(); // Basic/Standard/Premium packages
            $table->json('faqs')->nullable(); // FAQ schema
            $table->json('requirements')->nullable(); // Buyer requirements
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index('status');
            $table->index('slug');
            $table->index('category_id');
        });

        // Gig Orders
        Schema::create('gig_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gig_id')->constrained()->onDelete('cascade');
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('seller_id')->constrained('users')->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->decimal('commission', 10, 2);
            $table->decimal('seller_earnings', 10, 2);
            $table->enum('status', ['pending', 'in_progress', 'delivered', 'completed', 'cancelled', 'disputed']);
            $table->text('buyer_requirements')->nullable();
            $table->text('delivery_note')->nullable();
            $table->json('delivery_files')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();
            
            $table->index(['gig_id', 'status']);
            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
        });

        // Gig Reviews
        Schema::create('gig_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gig_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('gig_id')->constrained()->onDelete('cascade');
            $table->foreignId('reviewer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('seller_id')->constrained('users')->onDelete('cascade');
            $table->tinyInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->boolean('seller_response_sent')->default(false);
            $table->text('seller_response')->nullable();
            $table->timestamp('seller_responded_at')->nullable();
            $table->timestamps();
            
            $table->index('gig_id');
            $table->index('seller_id');
        });

        // Offerwall Integration
        Schema::create('offerwall_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // CPX Research, BitLabs, Primewall
            $table->string('slug')->unique();
            $table->text('api_key')->nullable();
            $table->string('iframe_url')->nullable();
            $table->boolean('is_active')->default(false);
            $table->integer('hold_days')->default(30);
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        // Offerwall Rewards (Pending for hold period)
        Schema::create('offerwall_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('provider_id')->constrained('offerwall_providers')->onDelete('cascade');
            $table->string('transaction_id');
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'verified', 'credited', 'rejected']);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('credited_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamps();
            
            $table->unique(['provider_id', 'transaction_id']);
            $table->index(['user_id', 'status']);
            $table->index('created_at');
        });

        // Affiliate System
        Schema::create('affiliate_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('referee_id')->constrained('users')->onDelete('cascade');
            $table->decimal('commission_earned', 12, 2)->default(0);
            $table->timestamps();
            
            $table->unique(['referrer_id', 'referee_id']);
            $table->index('referrer_id');
        });

        // Affiliate Commission Logs
        Schema::create('affiliate_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('referee_id')->constrained('users')->onDelete('cascade');
            $table->string('reference_type'); // Model type
            $table->unsignedBigInteger('reference_id'); // Model ID
            $table->decimal('referee_earnings', 12, 2);
            $table->decimal('commission_percent', 5, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            
            $table->index(['referrer_id', 'status']);
            $table->index(['referee_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('affiliate_commissions');
        Schema::dropIfExists('affiliate_referrals');
        Schema::dropIfExists('offerwall_rewards');
        Schema::dropIfExists('offerwall_providers');
        Schema::dropIfExists('gig_reviews');
        Schema::dropIfExists('gig_orders');
        Schema::dropIfExists('gigs');
    }
};
