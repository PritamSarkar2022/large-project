<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Facade as Google2FA;

class TwoFactorAuthController extends Controller
{
    protected $twoFactorService;

    public function __construct(TwoFactorService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
    }

    public function enable()
    {
        $user = Auth::user();

        if ($user->two_factor_enabled) {
            return back()->withErrors(['error' => '2FA is already enabled']);
        }

        $secret = $this->twoFactorService->generateSecretKey();
        $qrCode = $this->twoFactorService->getQRCode($user->email, $secret);

        // Store secret temporarily until verified
        session(['2fa_temp_secret' => $secret]);

        return view('profile.2fa.enable', compact('qrCode'));
    }

    public function confirmEnable(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $user = Auth::user();
        $secret = session('2fa_temp_secret');

        if (!$secret) {
            return back()->withErrors(['error' => 'Session expired. Please restart 2FA setup']);
        }

        $valid = $this->twoFactorService->verifyCode($secret, $request->code);

        if (!$valid) {
            return back()->withErrors(['code' => 'Invalid code. Please try again']);
        }

        // Generate recovery codes
        $recoveryCodes = $this->twoFactorService->generateRecoveryCodes();

        $user->update([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_recovery_codes' => json_encode($recoveryCodes),
        ]);

        session()->forget('2fa_temp_secret');

        return redirect()->route('profile.2fa.recovery-codes')
            ->with('success', '2FA enabled successfully. Save your recovery codes!');
    }

    public function showRecoveryCodes()
    {
        $user = Auth::user();
        
        if (!$user->two_factor_enabled) {
            return redirect()->route('profile.edit');
        }

        $codes = json_decode($user->two_factor_recovery_codes, true) ?? [];

        return view('profile.2fa.recovery-codes', compact('codes'));
    }

    public function regenerateRecoveryCodes()
    {
        $user = Auth::user();

        if (!$user->two_factor_enabled) {
            return back()->withErrors(['error' => '2FA is not enabled']);
        }

        $newCodes = $this->twoFactorService->generateRecoveryCodes();

        $user->update([
            'two_factor_recovery_codes' => json_encode($newCodes),
        ]);

        return redirect()->route('profile.2fa.recovery-codes')
            ->with('success', 'Recovery codes regenerated');
    }

    public function disable(Request $request)
    {
        $request->validate([
            'code' => 'required|digits:6',
        ]);

        $user = Auth::user();

        if (!$user->two_factor_enabled) {
            return back()->withErrors(['error' => '2FA is not enabled']);
        }

        $valid = $this->twoFactorService->verifyCode($user->two_factor_secret, $request->code);

        if (!$valid) {
            // Try recovery codes
            $recoveryCodes = json_decode($user->two_factor_recovery_codes, true) ?? [];
            if (!in_array($request->code, $recoveryCodes)) {
                return back()->withErrors(['code' => 'Invalid code']);
            }

            // Remove used recovery code
            $remainingCodes = array_diff($recoveryCodes, [$request->code]);
            $user->two_factor_recovery_codes = json_encode($remainingCodes);
        }

        $user->update([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
        ]);

        return back()->with('success', '2FA disabled successfully');
    }
}

// Verification Controller for ID verification
namespace App\Http\Controllers;

use App\Models\VerificationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VerificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $documents = VerificationDocument::where('user_id', $user->id)->get();

        return view('profile.verification.index', compact('documents'));
    }

    public function create()
    {
        return view('profile.verification.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'document_type' => 'required|in:id_card,passport,drivers_license',
            'front_image' => 'required|image|max:5120',
            'back_image' => 'nullable|image|max:5120',
            'selfie_image' => 'required|image|max:5120',
        ]);

        DB::beginTransaction();
        try {
            $frontPath = $request->file('front_image')->store('verifications', 'private');
            $backPath = $request->hasFile('back_image') 
                ? $request->file('back_image')->store('verifications', 'private') 
                : null;
            $selfiePath = $request->file('selfie_image')->store('verifications', 'private');

            VerificationDocument::create([
                'user_id' => Auth::id(),
                'document_type' => $request->document_type,
                'front_image' => $frontPath,
                'back_image' => $backPath,
                'selfie_image' => $selfiePath,
                'status' => 'pending',
            ]);

            DB::commit();

            return redirect()->route('verification.index')
                ->with('success', 'Documents uploaded successfully. Pending admin review.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(VerificationDocument $document)
    {
        if ($document->user_id !== Auth::id()) {
            abort(403);
        }

        if ($document->status !== 'rejected') {
            return back()->withErrors(['error' => 'Cannot delete pending or approved documents']);
        }

        $document->delete();

        return back()->with('success', 'Document deleted');
    }
}

// Admin Verification Controller
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VerificationDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VerificationController extends Controller
{
    public function index(Request $request)
    {
        $query = VerificationDocument::with(['user']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $documents = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.verifications.index', compact('documents'));
    }

    public function show(VerificationDocument $document)
    {
        $document->load('user');
        return view('admin.verifications.show', compact('document'));
    }

    public function approve(VerificationDocument $document)
    {
        DB::beginTransaction();
        try {
            // Mark user as verified
            $document->user->update(['is_verified' => true]);

            // Delete all verification documents (privacy-first)
            Storage::delete([$document->front_image, $document->back_image, $document->selfie_image]);
            
            $document->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            // Delete the record itself after approval
            $document->delete();

            DB::commit();

            return back()->with('success', 'Verification approved. User is now verified.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function reject(Request $request, VerificationDocument $document)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $document->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Verification rejected');
    }
}
