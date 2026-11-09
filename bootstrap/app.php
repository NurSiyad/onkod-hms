<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'lockdown' => \App\Http\Middleware\SystemLockdownMiddleware::class,
        ]);

        $middleware->appendToGroup('web', [
            \App\Http\Middleware\SystemLockdownMiddleware::class,
            \App\Http\Middleware\UserSessionMiddleware::class,
            \App\Http\Middleware\AuditLogMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // ================================================================
        // GROUP 12 — SCOPED EXCEPTION HANDLERS
        //
        // IMPORTANT: Only known user-facing exception categories are handled
        // here. QueryException, Error, TypeError, BadMethodCallException, and
        // all other genuine system/programming failures are intentionally NOT
        // caught — they remain genuine errors, get logged by Laravel's default
        // mechanism, and are never disguised as validation errors.
        // ================================================================

        // --- A. ValidationException (Category A: User Validation Error) ---
        // For AJAX/JSON requests only: return structured 422 JSON so the
        // global window.hmsHandleAjaxError() JS helper can display a
        // friendly SweetAlert popup on the client side.
        // For web requests: Laravel's existing behavior (redirect + withErrors)
        // is preserved — we do NOT override web behavior here.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->ajax()) {
                $messages = collect($e->errors())->flatten()->values()->all();
                return response()->json([
                    'hms_validation_error' => true,
                    'message'              => 'The given data was invalid.',
                    'errors'               => $e->errors(),
                    'messages'             => $messages,
                ], 422);
            }
            // For web: let Laravel's default redirect-with-errors behavior run
            return null;
        });

        // --- B. AuthorizationException / 403 (Category B: Authorization Error) ---
        // For AJAX/JSON: return structured 403 JSON.
        // For web: let Laravel render the custom errors/403.blade.php view.
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'hms_authorization_error' => true,
                    'message'                 => 'You do not have permission to perform this action.',
                ], 403);
            }
            return null; // Web: renders errors/403.blade.php via Laravel
        });

        // --- C. TokenMismatchException / 419 (CSRF Expiry) ---
        // For web: redirect back with a friendly session flag so the layout
        // can show a "Session Expired" SweetAlert popup.
        // For AJAX: return 419 JSON.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'hms_csrf_expired' => true,
                    'message'          => 'Your session has expired. Please refresh the page and try again.',
                ], 419);
            }
            return redirect()->back()
                ->withInput()
                ->with('csrf_expired', true);
        });

        // NOTE: QueryException, Error, TypeError, BadMethodCallException, and
        // all Throwable subtypes are intentionally NOT handled here.
        // They continue to be logged and reported through Laravel's default
        // error handling pipeline, and are never relabeled as validation errors.

    })->create();
