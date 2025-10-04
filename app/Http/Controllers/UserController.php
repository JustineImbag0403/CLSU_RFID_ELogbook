<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash; // Import Hash facade if you need to set a default password

class UserController extends Controller
{
    public function registerUser(Request $request)
    {
        // ... (Validation rules - remains the same) ...

        $validator = Validator::make($request->all(), [
            'uid' => ['required', 'string', 'max:255', 'unique:users'],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['student', 'faculty'])], 
            'department' => ['required', 'string', 'max:255'],
            'program' => [Rule::requiredIf($request->input('type') === 'student'), 'nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors(),], 422);
        }

        // Map form data to database column names
        $userType = $request->input('type') === 'student' ? 'Student' : 'Faculty'; 
        $course = $request->input('type') === 'student' ? $request->program : null;

        try {
            $user = User::create([
                'uid'              => $request->uid,
                'name'             => $request->name,
                'user_type'        => $userType,
                'dept_institution' => $request->department,
                'course'           => $course,
                
                // ⚠️ CRITICAL: Handle missing NOT NULL columns (e.g., email/password)
                // If your database *requires* these, uncomment and use default values:
                /*
                'email'            => $request->uid . '@clsu.edu.ph', // Use UID for a unique email placeholder
                'password'         => Hash::make('defaultpin'),     // Use a temporary default password/pin
                */
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully!',
                'user' => $user
            ], 201);

        } catch (\Exception $e) {
            // Log the detailed error message for debugging purposes
            \Log::error("User Registration Failed: " . $e->getMessage(), ['exception' => $e]);
            
            // Return a generic 500 error message to the client
            return response()->json([
                'success' => false,
                'message' => 'Registration failed due to a server configuration error.',
                'error_detail' => $e->getMessage() // Only include this line for testing, remove in production
            ], 500); 
        }
    }
}