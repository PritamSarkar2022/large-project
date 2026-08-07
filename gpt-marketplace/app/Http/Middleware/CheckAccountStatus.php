<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAccountStatus
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            // Check if account is frozen
            if ($request->user()->is_frozen) {
                // Allow access to support page and logout
                if (!$request->routeIs('support.*') && !$request->routeIs('logout')) {
                    return redirect()->route('support.show')
                        ->with('error', 'Your account has been frozen. Please contact support for assistance.');
                }
            }

            // Check 2FA requirement for admin/staff
            if ($request->user()->isStaff() && $request->user()->twoFactorAuth) {
                if ($request->user()->twoFactorAuth->enabled 
                    && !$request->session()->has('2fa_verified')) {
                    
                    if (!$request->routeIs('2fa.*')) {
                        return redirect()->route('2fa.verify');
                    }
                }
            }
        }

        return $next($request);
    }
}
