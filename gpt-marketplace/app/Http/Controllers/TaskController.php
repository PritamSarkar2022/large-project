<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\TaskSubmission;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index()
    {
        $tasks = Cache::remember('tasks_available_' . Auth::id(), 300, function () {
            return Campaign::where('status', 'active')
                ->where('type', 'micro-job')
                ->where('remaining_tasks', '>', 0)
                ->whereDoesntHave('submissions', function ($q) {
                    $q->where('user_id', Auth::id());
                })
                ->with(['user', 'category'])
                ->orderBy('created_at', 'desc')
                ->paginate(20);
        });

        return view('worker.tasks.index', compact('tasks'));
    }

    public function show(Campaign $campaign)
    {
        if ($campaign->status !== 'active' || $campaign->remaining_tasks <= 0) {
            abort(404);
        }

        $alreadySubmitted = $campaign->submissions()
            ->where('user_id', Auth::id())
            ->exists();

        if ($alreadySubmitted) {
            return redirect()->route('tasks.index')
                ->with('error', 'You have already submitted to this task.');
        }

        return view('worker.tasks.show', compact('campaign'));
    }

    public function submit(Request $request, Campaign $campaign)
    {
        $request->validate([
            'proof_text' => 'nullable|string|max:5000',
            'proof_image' => 'nullable|image|max:2048',
        ]);

        DB::beginTransaction();
        try {
            // Lock funds in escrow (already done when campaign created)
            
            $imagePath = null;
            if ($request->hasFile('proof_image')) {
                $imagePath = $request->file('proof_image')->store('task-proofs', 'public');
                // Image optimization would happen here via service
            }

            $submission = TaskSubmission::create([
                'campaign_id' => $campaign->id,
                'user_id' => Auth::id(),
                'proof_text' => $request->proof_text,
                'proof_image' => $imagePath,
                'status' => 'pending',
            ]);

            DB::commit();
            Cache::forget('tasks_available_' . Auth::id());

            return redirect()->route('tasks.my-submissions')
                ->with('success', 'Task submitted successfully. Waiting for approval.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Submission failed. Please try again.']);
        }
    }

    public function mySubmissions()
    {
        $submissions = TaskSubmission::where('user_id', Auth::id())
            ->with(['campaign.user', 'campaign.category'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('worker.tasks.my-submissions', compact('submissions'));
    }

    // Advertiser methods
    public function advertiserSubmissions(Campaign $campaign)
    {
        if ($campaign->user_id !== Auth::id()) {
            abort(403);
        }

        $submissions = $campaign->submissions()
            ->where('status', 'pending')
            ->with('user')
            ->paginate(20);

        return view('advertiser.tasks.submissions', compact('campaign', 'submissions'));
    }

    public function reviewSubmission(Request $request, TaskSubmission $submission)
    {
        $campaign = $submission->campaign;
        
        if ($campaign->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'nullable|string|max:500',
            'rating' => 'nullable|integer|min:1|max:5',
        ]);

        DB::beginTransaction();
        try {
            if ($request->action === 'approve') {
                $submission->update(['status' => 'approved']);

                // Release escrow to worker
                $workerWallet = Wallet::where('user_id', $submission->user_id)->where('type', 'earning')->first();
                $workerWallet->increment('balance', $campaign->price_per_task);

                // Deduct from escrow (advertiser wallet already deducted)
                $advertiserWallet = Wallet::where('user_id', Auth::id())->where('type', 'advertising')->first();
                $advertiserWallet->decrement('escrow_balance', $campaign->price_per_task);

                // Update quality score
                $submission->user->updateQualityScore(true);

                if ($request->filled('rating')) {
                    $submission->user->reviews()->create([
                        'from_user_id' => Auth::id(),
                        'rating' => $request->rating,
                        'comment' => $request->comment ?? null,
                    ]);
                }

                $campaign->decrement('remaining_tasks');
                if ($campaign->remaining_tasks == 0) {
                    $campaign->update(['status' => 'completed']);
                }

            } else {
                $submission->update([
                    'status' => 'rejected',
                    'rejection_reason' => $request->rejection_reason,
                ]);

                // Return funds from escrow to advertiser
                $advertiserWallet = Wallet::where('user_id', Auth::id())->where('type', 'advertising')->first();
                $advertiserWallet->increment('escrow_balance', $campaign->price_per_task);

                // Update quality score
                $submission->user->updateQualityScore(false);
            }

            DB::commit();
            Cache::forget('tasks_available_*');

            return back()->with('success', 'Submission reviewed successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Review failed. Please try again.']);
        }
    }
}
