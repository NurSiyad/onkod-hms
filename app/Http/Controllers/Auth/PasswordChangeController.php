<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PasswordChangeController extends Controller
{
    /**
     * Show the mandatory password change form.
     */
    public function show()
    {
        return view('auth.password_change');
    }

    /**
     * Process the password change submission.
     */
    public function update(Request $request)
    {
        $request->validate([
            'current_password'      => 'required|string',
            'password'              => 'required|string|min:8|confirmed|different:current_password',
        ], [
            'password.different'    => 'Your new password cannot be the same as your current default password.',
            'password.min'          => 'Your new password must be at least 8 characters long.',
            'password.confirmed'    => 'Password confirmation does not match.',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'The provided current password does not match our records.']);
        }

        $user->password = Hash::make($request->password);
        $user->must_change_password = false;
        $user->save();

        // Redirect to appropriate landing page
        $landingPage = $user->default_landing_page ?: '/dashboard';
        return redirect($landingPage)->with('success', 'Your password has been changed successfully. You may now continue using the system.');
    }
}
