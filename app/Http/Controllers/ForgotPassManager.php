<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon; // Import Carbon for date handling
use App\Models\Admin; // Assuming you have an Admin model
use Illuminate\Support\Facades\Hash; // Import Hash for password hashing
use Illuminate\Support\Str; // Import Str for generating random strings
use Illuminate\Support\Facades\RateLimiter; // Import RateLimiter

class ForgotPassManager extends Controller
{
    function ForgotPass()
    {
        return view('forgot-password'); // Assuming you have a view for forgot password
    }

    function ForgotPassPost(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:admin,email', // Ensure the email exists in the admin table
        ]);

        // --- Start of Recommended Fix: Rate Limiting ---
        // This prevents spamming and excessive requests from the same email.
        // Adjust the rate limit as needed (e.g., 1 attempt per minute per email)
        $key = 'forgot-password:' . $request->email;
        if (RateLimiter::tooManyAttempts($key, 1)) { // 1 attempt per minute
            $seconds = RateLimiter::availableIn($key);
            return redirect()->back()->withErrors(['email' => "Please wait before requesting another password reset link. Try again in " . $seconds . " seconds."]);
        }
        RateLimiter::hit($key);
        // --- End of Recommended Fix: Rate Limiting ---

        $token = Str::random(60); // Generate a random token

        // --- Start of Recommended Fix: Invalidate Previous Tokens ---
        // Delete any existing tokens for this email before inserting a new one.
        // This ensures only the latest link is valid, improving security and user experience.
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();
        // --- End of Recommended Fix: Invalidate Previous Tokens ---

        DB::table('password_reset_tokens')->insert([
            'email' => $request->email,
            'token' => $token,
            'created_at' => Carbon::now(),
        ]);

        Mail::send('emails.forgot-password', ['token' => $token], function ($message) use ($request) {
            $message->to($request->email);
            $message->subject('Reset Password Notification');
        });

        return redirect()->back()->with('success', 'We have emailed your password reset link!');
    }

    function ResetPass($token)
    {
        return view('reset-password', compact('token')); // Assuming you have a view for reset password
    }

    function ResetPassPost(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:admin,email',
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required'
        ]);

       $tokenData = DB::table('password_reset_tokens')
                ->where([
                    'email' => $request->email,
                    'token' => $request->token,
                ])
                ->first();

        if (!$tokenData) {
            // Also add a check for token expiration here if not already done by a middleware
            // For example: if (Carbon::parse($tokenData->created_at)->addMinutes(config('auth.passwords.users.expire'))->isPast()) { ... }
            return redirect()->to(route('resetpassword'))->with("error", "Invalid or expired password reset link.");
        }

        Admin::where('email', $request->email)->update([
            'password' => Hash::make($request->password), // Hash the new password
        ]);

        // Delete the token after successful password reset
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();
        return redirect()->to(route('login'))->with('success', 'Password has been reset successfully. You can now login with your new password.');
    }
}