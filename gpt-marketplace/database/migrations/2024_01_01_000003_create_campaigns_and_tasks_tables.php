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
        // Campaign Categories (Admin-defined with fixed pricing)
        Schema::create('campaign_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('min_price', 10, 2)->default(0.01);
            $table->decimal('max_price', 10, 2)->default(100);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            $table->index('is_active');
            $table->index('sort_order');
        });

        // PTC Ads (Paid To Click)
        Schema::create('ptc_ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Advertiser
            $table->foreignId('category_id')->constrained('campaign_categories')->onDelete('restrict');
            $table->string('title');
            $table->text('description');
            $table->string('url');
            $table->decimal('price_per_click', 10, 4);
            $table->integer('total_clicks');
            $table->integer('clicked_count')->default(0);
            $table->integer('duration_seconds')->default(30);
            $table->enum('status', ['pending_review', 'active', 'paused', 'completed', 'rejected'])->default('pending_review');
            $table->boolean('is_featured')->default(false);
            $table->decimal('featured_fee', 10, 2)->default(0);
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('escrow_amount', 12, 2);
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index('status');
            $table->index('is_featured');
        });

        // PTC Clicks Tracking
        Schema::create('ptc_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ptc_ad_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Worker
            $table->string('ip_address', 45);
            $table->string('user_agent')->nullable();
            $table->enum('status', ['viewing', 'completed', 'invalid', 'fraudulent'])->default('viewing');
            $table->integer('view_duration')->default(0); // In seconds
            $table->boolean('used_visibility_api')->default(true);
            $table->integer('tab_switches')->default(0);
            $table->decimal('reward_amount', 10, 4)->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index(['ptc_ad_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index('ip_address');
        });

        // Micro Jobs / Tasks
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Advertiser
            $table->foreignId('category_id')->constrained('campaign_categories')->onDelete('restrict');
            $table->string('title');
            $table->text('description');
            $table->text('instructions');
            $table->enum('task_type', ['data_entry', 'social_media', 'content_creation', 'testing', 'research', 'other']);
            $table->decimal('budget', 10, 2);
            $table->integer('slots_available');
            $table->integer('slots_filled')->default(0);
            $table->enum('status', ['pending_review', 'active', 'paused', 'completed', 'rejected'])->default('pending_review');
            $table->boolean('is_featured')->default(false);
            $table->decimal('featured_fee', 10, 2)->default(0);
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('reviewed_at')->nullable();
            $table->decimal('escrow_amount', 12, 2);
            $table->integer('completion_deadline_days')->default(7);
            $table->timestamps();
            
            $table->index(['user_id', 'status']);
            $table->index('status');
            $table->index('task_type');
        });

        // Task Submissions
        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Worker
            $table->text('submission_text')->nullable();
            $table->json('submission_images')->nullable(); // Array of image paths
            $table->string('submission_file')->nullable();
            $table->enum('status', ['submitted', 'approved', 'rejected', 'revision_requested'])->default('submitted');
            $table->text('admin_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->decimal('reward_amount', 10, 2);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            
            $table->index(['task_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index('created_at');
        });

        // Task Reviews (Advertiser rates Worker)
        Schema::create('task_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_submission_id')->constrained()->onDelete('cascade');
            $table->foreignId('task_id')->constrained()->onDelete('cascade');
            $table->foreignId('worker_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('advertiser_id')->constrained('users')->onDelete('cascade');
            $table->tinyInteger('rating')->default(5); // 1-5 stars
            $table->text('comment')->nullable();
            $table->timestamps();
            
            $table->index('worker_id');
            $table->index('task_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_reviews');
        Schema::dropIfExists('task_submissions');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('ptc_clicks');
        Schema::dropIfExists('ptc_ads');
        Schema::dropIfExists('campaign_categories');
    }
};
