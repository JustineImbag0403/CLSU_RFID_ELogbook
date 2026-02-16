<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class RegisteredUserController extends Controller
{
    public function index(Request $request)
    {
        try {
            $perPage = (int) $request->input('per_page', 10);
            $search = trim((string) $request->input('search', ''));

            $query = User::query();

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('uid', 'LIKE', "%{$search}%")
                      ->orWhere('name', 'LIKE', "%{$search}%")
                      ->orWhere('user_type', 'LIKE', "%{$search}%")
                      ->orWhere('course', 'LIKE', "%{$search}%")
                      ->orWhere('dept_institution', 'LIKE', "%{$search}%");
                });
            }

            $users = $query->orderBy('uid', 'desc')->paginate($perPage);

            // Decide whether to return JSON (API / AJAX) or the blade view
            $isApiCall = $request->is('api/*')
                         || $request->wantsJson()
                         || $request->header('X-Requested-With') === 'XMLHttpRequest'
                         || $request->ajax();

            if ($isApiCall) {
                return response()->json($users);
            }

            return view('registered-users');
        } catch (\Throwable $e) {
            Log::error('RegisteredUserController@index error: ' . $e->getMessage());

            // If API/AJAX, return JSON error
            if ($request->is('api/*') || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'error' => 'Failed to fetch users',
                    'details' => $e->getMessage()
                ], 500);
            }

            // Otherwise show error page (or you can redirect back)
            abort(500, 'Failed to fetch users');
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'uid' => 'required|string|max:255|unique:users,uid',
            'name' => 'required|string|max:255',
            'user_type' => 'required|string|max:50',
            'course' => 'nullable|string|max:255',
            'dept_institution' => 'nullable|string|max:255',
        ]);

        try {
            $user = User::create($validated);
            return response()->json($user, 201);
        } catch (\Throwable $e) {
            Log::error('RegisteredUserController@store error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to create user', 'details' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $uid)
    {
        try {
            $user = User::findOrFail($uid);

            $validated = $request->validate([
                // uid itself should not be blindly changed; you can validate if you allow changing:
                'name' => 'required|string|max:255',
                'user_type' => 'required|string|max:50',
                'course' => 'nullable|string|max:255',
                'dept_institution' => 'nullable|string|max:255',
            ]);

            $user->update($validated);

            return response()->json($user);
        } catch (\Throwable $e) {
            Log::error('RegisteredUserController@update error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to update user', 'details' => $e->getMessage()], 500);
        }
    }
    public function destroy($uid)
{
    try {
        $user = User::findOrFail($uid);
        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    } catch (\Throwable $e) {
        Log::error('RegisteredUserController@destroy error: ' . $e->getMessage());
        return response()->json([
            'error' => 'Failed to delete user', 
            'details' => $e->getMessage()
        ], 500);
    }
}
}
