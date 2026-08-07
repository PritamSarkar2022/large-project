<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampaignController extends Controller
{
    public function index()
    {
        $campaigns = Campaign::where('user_id', Auth::id())
            ->with(['category'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('advertiser.campaigns.index', compact('campaigns'));
    }

    public function create()
    {
        $categories = Category::where('type', 'campaign')->where('active', true)->get();
        
        // Get min/max prices for each category
        $categoryPrices = $categories->pluck('max_price', 'id');
        
        return view('advertiser.campaigns.create', compact('categories', 'categoryPrices'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'category_id' => 'required|exists:categories,id',
            'type' => 'required|in:micro-job,ptc-ad',
            'price_per_task' => 'required|numeric|min:0.01|max:1000',
            'total_tasks' => 'required|integer|min:1|max:100000',
            'target_countries' => 'nullable|array',
            'target_countries.*' => 'string|size:2',
            'featured' => 'boolean',
        ]);

        $category = Category::find($request->category_id);
        
        // Validate price within category limits
        if ($request->price_per_task < $category->min_price || 
            $request->price_per_task > $category->max_price) {
            return back()->withErrors([
                'price_per_task' => "Price must be between {$category->min_price} and {$category->max_price} for this category"
            ])->withInput();
        }

        $totalCost = $request->price_per_task * $request->total_tasks;
        $featuredFee = $request->has('featured') ? config('marketplace.featured_campaign_fee', 10) : 0;
        $grandTotal = $totalCost + $featuredFee;

        DB::beginTransaction();
        try {
            $wallet = Wallet::where('user_id', Auth::id())->where('type', 'advertising')->first();
            
            if ($wallet->balance < $grandTotal) {
                throw new \Exception('Insufficient advertising balance');
            }

            // Deduct funds
            $wallet->decrement('balance', $grandTotal);
            $wallet->increment('escrow_balance', $totalCost);

            if ($featuredFee > 0) {
                Transaction::create([
                    'user_id' => Auth::id(),
                    'wallet_id' => $wallet->id,
                    'type' => 'debit',
                    'amount' => $featuredFee,
                    'description' => 'Featured campaign fee',
                    'reference' => 'FEATURED_' . strtoupper(Str::random(10)),
                ]);
            }

            $campaign = Campaign::create([
                'user_id' => Auth::id(),
                'title' => $request->title,
                'slug' => Str::slug($request->title) . '-' . time(),
                'description' => $request->description,
                'category_id' => $request->category_id,
                'type' => $request->type,
                'price_per_task' => $request->price_per_task,
                'total_tasks' => $request->total_tasks,
                'remaining_tasks' => $request->total_tasks,
                'target_countries' => $request->target_countries ?? [],
                'featured' => $request->has('featured'),
                'status' => 'pending_review',
            ]);

            DB::commit();
            Cache::forget('tasks_available_*');

            return redirect()->route('advertiser.campaigns.index')
                ->with('success', 'Campaign created successfully. Pending admin review.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(Campaign $campaign)
    {
        if ($campaign->user_id !== Auth::id()) {
            abort(403);
        }

        $campaign->load(['submissions.user', 'category']);
        return view('advertiser.campaigns.show', compact('campaign'));
    }

    public function edit(Campaign $campaign)
    {
        if ($campaign->user_id !== Auth::id()) {
            abort(403);
        }

        if ($campaign->status !== 'draft' && $campaign->status !== 'rejected') {
            return back()->withErrors(['error' => 'Cannot edit active or completed campaigns']);
        }

        $categories = Category::where('type', 'campaign')->where('active', true)->get();
        return view('advertiser.campaigns.edit', compact('campaign', 'categories'));
    }

    public function update(Request $request, Campaign $campaign)
    {
        if ($campaign->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'category_id' => 'required|exists:categories,id',
            'price_per_task' => 'required|numeric|min:0.01|max:1000',
            'total_tasks' => 'required|integer|min:1|max:100000',
            'target_countries' => 'nullable|array',
        ]);

        $campaign->update($request->all());
        
        return redirect()->route('advertiser.campaigns.index')
            ->with('success', 'Campaign updated successfully.');
    }

    public function destroy(Campaign $campaign)
    {
        if ($campaign->user_id !== Auth::id()) {
            abort(403);
        }

        if ($campaign->status === 'active') {
            return back()->withErrors(['error' => 'Cannot delete active campaign']);
        }

        // Return escrow funds
        if ($campaign->escrow_balance > 0) {
            $wallet = Wallet::where('user_id', Auth::id())->where('type', 'advertising')->first();
            $wallet->increment('balance', $campaign->escrow_balance);
            $wallet->decrement('escrow_balance', $campaign->escrow_balance);
        }

        $campaign->delete();
        
        return redirect()->route('advertiser.campaigns.index')
            ->with('success', 'Campaign deleted successfully.');
    }
}
