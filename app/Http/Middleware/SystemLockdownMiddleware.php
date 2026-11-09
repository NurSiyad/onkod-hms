<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;

class SystemLockdownMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if lockdown mode is enabled in Settings
        $lockdownEnabled = Setting::get('system_lockdown', '0') === '1';

        if ($lockdownEnabled) {
            // Root Admin always bypasses lockdown
            if (Auth::check() && Auth::user()->isRootAdmin()) {
                return $next($request);
            }

            // If user is logged in (but not Root Admin), force logout
            if (Auth::check()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('lockdown')->withErrors([
                    'email' => Setting::get('lockdown_message', 'The system is currently undergoing maintenance.')
                ]);
            }

            // Allowed guest routes during lockdown
            $allowedRoutes = ['login', 'logout', 'lockdown'];
            if (!$request->is('login') && !$request->is('logout') && !$request->is('lockdown')) {
                return redirect()->route('lockdown');
            }
        }

        return $next($request);
    }
}
