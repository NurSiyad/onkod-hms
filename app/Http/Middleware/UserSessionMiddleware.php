<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class UserSessionMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            // 1. Force logout if account has been disabled
            if ($user->status == 0) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors(['email' => 'Your account has been disabled by the administrator.']);
            }

            // 2. Track login time in session to handle force logout
            if (!$request->session()->has('logged_in_at')) {
                $request->session()->put('logged_in_at', now()->timestamp);
            }

            // 3. Force logout if a force logout was requested after the session started
            if ($user->force_logout_at && $request->session()->get('logged_in_at') < $user->force_logout_at->timestamp) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->withErrors(['email' => 'Your session has been terminated by the administrator.']);
            }

            // 3b. Mandatory Password Change on First Login / Reset
            if ($user->must_change_password) {
                $routeName = $request->route() ? $request->route()->getName() : null;
                $path = $request->path();
                $allowedRoutes = ['password.change', 'password.change.update', 'logout'];
                $allowedPaths = ['password/change', 'logout', 'api/ping'];

                if (!in_array($routeName, $allowedRoutes, true) && !in_array($path, $allowedPaths, true)) {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json(['message' => 'Password change required before proceeding.'], 403);
                    }
                    return redirect()->route('password.change')->with('warning', 'You must change your default password before accessing the system.');
                }
            }

            // 4. Restore Idle → Online on real page navigations and form submissions.
            //
            //    last_activity_at is primarily managed by the /api/ping heartbeat endpoint,
            //    which the client-side JS calls on real human interactions (clicks, keypresses,
            //    tab restore, page load). The ping endpoint handles Online → Idle → Online
            //    for all interaction-driven cases.
            //
            //    This block adds a safety-net for full page loads (e.g. the user navigates to
            //    a new page while idle): if the user has been idle ≥ 5 minutes and the current
            //    request is NOT a background AJAX / JSON call, immediately restore their
            //    last_activity_at so they appear Online on the next status poll.
            //
            //    The critical guard is !$request->expectsJson():
            //      - Full page loads  → browser sends Accept: text/html  → expectsJson() = false → UPDATE ✓
            //      - /api/ping fetch  → sends Accept: application/json   → expectsJson() = true  → SKIP (route handles it)
            //      - jQuery $.ajax    → sets X-Requested-With header     → expectsJson() = true  → SKIP
            //      - Dashboard stats, presence poll, queue live, etc.    → expectsJson() = true  → SKIP
            //
            //    This means background requests never keep users Online or prevent them
            //    from becoming Idle, while real page navigation reliably restores Online status.
            $lastActivity = $user->last_activity_at;
            if ($lastActivity
                && $lastActivity->diffInMinutes(now()) >= 5
                && !$request->expectsJson()) {
                $user->last_activity_at = now();
                $user->save();
            }
        }

        return $next($request);
    }
}
