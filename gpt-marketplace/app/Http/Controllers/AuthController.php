<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wallet;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use PragmaRX\Google2FA\Facade as Google2FA;

class AuthController extends Controller
{
    protected $twoFactorService;

    public function __construct(TwoFactorService $twoFactorService)
    {
        $this->twoFactorService = $twoFactorService;
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
            '2fa_code' => 'nullable|digits:6',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return redirect()->back()->withErrors(['email' => 'Invalid credentials']);
        }

        if ($user->is_frozen) {
            return redirect()->back()->withErrors(['email' => 'Account frozen due to security reasons. Contact support.']);
        }

        // 2FA Check
        if ($user->two_factor_enabled && $request->filled('2fa_code')) {
            $valid = $this->twoFactorService->verifyCode($user->two_factor_secret, $request->2fa_code);
            if (!$valid) {
                return redirect()->back()->withErrors(['2fa_code' => 'Invalid 2FA code']);
            }
        } elseif ($user->two_factor_enabled && !$request->filled('2fa_code')) {
            session(['2fa_pending_user_id' => $user->id]);
            return redirect()->route('2fa.verify');
        }

        Auth::login($user);
        
        // Log IP and Geolocation
        $user->updateLastLogin($request->ip());

        return redirect()->intended('/dashboard');
    }

    public function show2faVerify()
    {
        if (!session()->has('2fa_pending_user_id')) {
            return redirect()->route('login');
        }
        return view('auth.2fa-verify');
    }

    public function verify2fa(Request $request)
    {
        $userId = session('2fa_pending_user_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);
        $valid = $this->twoFactorService->verifyCode($user->two_factor_secret, $request->code);

        if ($valid) {
            session()->forget('2fa_pending_user_id');
            Auth::login($user);
            $user->updateLastLogin($request->ip());
            return redirect()->intended('/dashboard');
        }

        return back()->withErrors(['code' => 'Invalid 2FA code']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
