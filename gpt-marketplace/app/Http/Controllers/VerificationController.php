<?php

namespace App\Http\Controllers;

use App\Models\IdentityVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class VerificationController extends Controller
{
    /**
     * Display pending verifications (Admin only)
     */
    public function pending()
    {
        $verifications = IdentityVerification::with('user')
            ->where('status', 'pending')
            ->latest()
            ->paginate(20);

        return view('admin.verifications.pending', compact('verifications'));
    }

    /**
     * Approve identity verification
     */
    public function approve(IdentityVerification $verification)
    {
        $this->authorize('approve', $verification);

        // Update status
        $verification->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        // Mark user as verified
        $verification->user->update(['is_verified' => true]);

        // CRITICAL: Delete all ID images for privacy
        if ($verification->id_front_path && Storage::disk('public')->exists($verification->id_front_path)) {
            Storage::disk('public')->delete($verification->id_front_path);
        }
        
        if ($verification->id_back_path && Storage::disk('public')->exists($verification->id_back_path)) {
            Storage::disk('public')->delete($verification->id_back_path);
        }
        
        if ($verification->selfie_path && Storage::disk('public')->exists($verification->selfie_path)) {
            Storage::disk('public')->delete($verification->selfie_path);
        }

        // Clear paths from database
        $verification->update([
            'id_front_path' => null,
            'id_back_path' => null,
            'selfie_path' => null,
        ]);

        return redirect()->back()->with('success', 'Verification approved and ID images deleted.');
    }

    /**
     * Reject identity verification
     */
    public function reject(IdentityVerification $verification, Request $request)
    {
        $this->authorize('reject', $verification);

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $verification->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        // CRITICAL: Delete all ID images for privacy
        if ($verification->id_front_path && Storage::disk('public')->exists($verification->id_front_path)) {
            Storage::disk('public')->delete($verification->id_front_path);
        }
        
        if ($verification->id_back_path && Storage::disk('public')->exists($verification->id_back_path)) {
            Storage::disk('public')->delete($verification->id_back_path);
        }
        
        if ($verification->selfie_path && Storage::disk('public')->exists($verification->selfie_path)) {
            Storage::disk('public')->delete($verification->selfie_path);
        }

        // Clear paths from database
        $verification->update([
            'id_front_path' => null,
            'id_back_path' => null,
            'selfie_path' => null,
        ]);

        return redirect()->back()->with('success', 'Verification rejected and ID images deleted.');
    }
}
