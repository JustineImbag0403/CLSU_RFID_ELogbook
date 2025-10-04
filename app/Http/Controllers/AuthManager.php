<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session; // <-- Import Session facade
use App\Models\Admin; // Assuming Admin model is in App\Models namespace
use Illuminate\Validation\ValidationException; // <-- Import ValidationException

class AuthManager extends Controller
{
    // If this controller is solely for Admin authentication,
    // you might consider adding a constructor to apply the 'guest:admin' middleware.
    // public function __construct()
    // {
    //     $this->middleware('guest:admin')->except('logout');
    // }

    public function login()
    {
        return view('login'); // Assuming this is for regular users or a generic login
    }

    public function signup()
    {
        return view('signup'); // Assuming your regular user signup view
    }


    public function loginPost(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);

        $credentials = $request->only('email', 'password');

        // IMPORTANT: Specify the guard if this is for admin login
        // If this is for regular user login, Auth::attempt() is fine (uses 'web' by default)
        if (Auth::guard('admin')->attempt($credentials)) { // <-- Use the 'admin' guard
            $request->session()->regenerate(); // Regenerate session ID for security
            return redirect()->intended(route('dashboard'))->with('success', 'Login successful'); // <-- Use named route
        }

        return redirect()->back()->withErrors(['email' => 'Invalid credentials'])->withInput();
    }


    public function signupPost(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:admin,email', // <-- unique rule for 'admin' table
                // FIX: Removed 'confirmed' rule as the blade template doesn't have password_confirmation
                'password' => [
                    'required',
                    'string',
                    'min:8',
                    'regex:/^(?=.*[!@#$%^&*])[a-zA-Z0-9!@#$%^&*]{8,}$/' // Keep your regex
                ],
            ]);

            // Create admin user
            $admin = Admin::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            if ($admin) {
                return redirect()->route('login')->with('success', 'Registration successful, please login.'); // <-- Use named route
            } else {
                return redirect()->back()->withErrors(['email' => 'Registration failed.'])->withInput();
            }
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            \Log::error('Admin registration failed: ' . $e->getMessage(), ['request' => $request->all(), 'trace' => $e->getTraceAsString()]);
            return redirect()->back()->with('error', 'An unexpected error occurred during registration.')->withInput();
        }
    }


    public function logout()
    {
        // If this logout is for admins, specify the guard
        Auth::guard('admin')->logout(); // <-- Specify the 'admin' guard for logout

        Session::flush(); // Clears ALL session data. Use Auth::logout() first, then maybe Session::invalidate() if you only want to clear current session.
        $request->session()->invalidate(); // Invalidate the current session
        $request->session()->regenerateToken(); // Regenerate CSRF token

        return redirect()->route('login')->with('success', 'Logged out successfully.'); // <-- Use named route
    }
}