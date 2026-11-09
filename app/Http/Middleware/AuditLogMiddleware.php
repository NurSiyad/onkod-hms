<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log state-changing actions from authenticated users (and successful ones)
        if (Auth::check() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            // Check if request was successful (2xx or 3xx redirect)
            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 400) {
                $path = $request->path();
                $method = $request->method();

                // Clean up request payload for security
                $payload = $request->except(['password', 'password_confirmation', '_token', '_method']);

                // Map prefixes to readable modules
                $segments = explode('/', $path);
                $module = $segments[0] ?? 'general';

                $eventType = 'action';
                if ($method === 'POST') $eventType = 'create';
                if (in_array($method, ['PUT', 'PATCH'])) $eventType = 'update';
                if ($method === 'DELETE') $eventType = 'delete';

                // Skip logging background/temporary paths
                if ($module === 'livewire' || strpos($path, 'debug') !== false) {
                    return $response;
                }

                $desc = "User performed $method request on /$path";

                AuditLog::create([
                    'user_id' => Auth::id(),
                    'event_type' => $eventType,
                    'module' => ucfirst($module),
                    'description' => $desc,
                    'new_values' => $payload,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }
        }

        return $response;
    }
}
