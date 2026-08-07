<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Show registration form.
     */
    public function showRegisterForm()
    {
        return view('auth.register');
    }

    /**
     * Register a new user.
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'country' => ['required', 'string', 'max:2'],
            'referral_code' => ['nullable', 'string', 'exists:users,referral_code'],
        ]);

        // Get IP and country for registration
        $ipAddress = $request->ip();
        $registrationCountry = $this->getCountryFromIp($ipAddress);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'country' => $request->country,
            'registration_ip' => $ipAddress,
            'registration_country' => $registrationCountry ?? $request->country,
            'referred_by' => $request->referral_code ? 
                User::where('referral_code', $request->referral_code)->value('id') : null,
        ]);

        // Create wallets for the user
        Wallet::create([
            'user_id' => $user->id,
            'type' => 'earning',
            'balance' => 0,
            'pending_balance' => 0,
        ]);

        Wallet::create([
            'user_id' => $user->id,
            'type' => 'advertising',
            'balance' => 0,
            'pending_balance' => 0,
        ]);

        // Assign default role
        $user->assignRole('worker');

        Auth::login($user);

        return redirect()->route('worker.dashboard')
            ->with('success', 'Account created successfully! Welcome to GPT Marketplace.');
    }

    /**
     * Show login form.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * Login user.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Check if 2FA is enabled
            $user = Auth::user();
            if ($user->twoFactorAuth && $user->twoFactorAuth->enabled) {
                return redirect()->route('2fa.verify');
            }

            // Redirect based on role
            if ($user->hasRole('admin') || $user->hasRole('staff')) {
                return redirect()->intended(route('admin.dashboard'));
            } elseif ($user->hasRole('advertiser')) {
                return redirect()->intended(route('advertiser.dashboard'));
            } else {
                return redirect()->intended(route('worker.dashboard'));
            }
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Logout user.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out.');
    }

    /**
     * Get country from IP using free API.
     */
    private function getCountryFromIp($ipAddress)
    {
        if (in_array($ipAddress, ['127.0.0.1', '::1', 'localhost'])) {
            return null;
        }

        try {
            $url = config('app.ip_api_url', 'http://ip-api.com/json/') . $ipAddress;
            $response = file_get_contents($url);

            if ($response) {
                $data = json_decode($response, true);
                if ($data && isset($data['status']) && $data['status'] === 'success') {
                    return $data['countryCode'] ?? null;
                }
            }
        } catch (\Exception $e) {
            \Log::error('IP geolocation failed: ' . $e->getMessage());
        }

        return null;
    }
}
