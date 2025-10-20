<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RfidLog; // Import the RfidLog model
use Carbon\Carbon; // For handling time
use Illuminate\Support\Facades\DB; // For using DB::raw()
use Illuminate\Support\Facades\Log; // For error logging

class ManualLogController extends Controller
{
    /**
     * Display the manual logging form.
     */
    public function index()
    {
        return view('manual-log');
    }

    /**
     * Handle a manual time-in submission.
     */
    public function storeTimeIn(Request $request)
    {
        // Validate the incoming request data
        $request->validate([
            'user_type' => 'required|in:student,faculty,visitor',
            'name' => 'required|string|max:255',
            'purpose' => 'required|string|max:255',
            'facility' => 'required|string|max:255',
            'department' => 'nullable|string|max:255',
            'course' => 'nullable|string|max:255',
            'institution' => 'nullable|string|max:255',
        ]);

        $courseToStore = null;
        $deptInstitutionToStore = null;

        if ($request->user_type === 'student' || $request->user_type === 'faculty') {
            $courseToStore = $request->course;
            $deptInstitutionToStore = $request->department;
        } elseif ($request->user_type === 'visitor') {
            $deptInstitutionToStore = $request->institution;
        }

        try {
            $log = RfidLog::create([
                'user_id' => null,
                'user_type' => $request->user_type,
                'name' => $request->name,
                'purpose' => $request->purpose,
                'facility_name' => $request->facility,
                'time_in' => Carbon::now(),
                'time_out' => null,
                'scan_time' => Carbon::now(),
                'course' => $courseToStore,
                'dept_institution' => $deptInstitutionToStore,
            ]);

            return response()->json(['message' => 'Time-in successful!', 'log_id' => $log->id], 200);

        } catch (\Exception $e) {
            Log::error('Manual time-in failed: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to log time-in. A system error occurred.'], 500);
        }
    }

    /**
     * Get a list of users currently timed in for the manual time-out section.
     * This function correctly searches only for users who have NOT been timed out.
     */
    public function getTimedInUsers(Request $request)
    {
        $searchName = $request->query('search');

        $query = RfidLog::whereNull('time_out') // This line ensures only active users are found
                        ->whereNull('user_id'); 

        if ($searchName) {
            $query->where('name', 'like', '%' . $searchName . '%');
        }

        $users = $query->orderBy('time_in', 'desc')->get()->map(function($log) {
            return [
                'id' => $log->id,
                'name' => $log->name,
                'user_type' => $log->user_type,
                'purpose' => $log->purpose,
                'facility_name' => $log->facility_name,
                'time_in' => $log->time_in ? $log->time_in->toIso8601String() : null,
                'course' => $log->course,
                'dept_institution' => $log->dept_institution,
            ];
        });

        return response()->json($users);
    }

    /**
     * Handle a manual time-out submission.
     */
    public function updateTimeOut(Request $request, $id)
    {
        try {
            $log = RfidLog::where('id', $id)
                          ->whereNull('time_out')
                          ->whereNull('user_id')
                          ->first();

            if (!$log) {
                return response()->json(['error' => 'Active log entry not found or already timed out.'], 404);
            }

            $log->time_out = Carbon::now();
            $log->save();

            return response()->json(['message' => 'Time-out successful!', 'log_id' => $log->id], 200);

        } catch (\Exception $e) {
            Log::error('Manual time-out failed for ID ' . $id . ': ' . $e->getMessage());
            return response()->json(['error' => 'Failed to log time-out. A system error occurred.'], 500);
        }
    }

    /**
     * Automatically times out all users (RFID and manual) who have not timed out.
     * This is the function triggered by the dashboard.
     */
    public function autoTimeoutOldEntries()
    {
        try {
            // This query finds all entries with no time_out and sets it to 11:59:59 PM of their time_in date.
            $updatedCount = RfidLog::whereNull('time_out')
                                   ->whereDate('time_in', '<=', Carbon::today())
                                   ->update([
                                       'time_out' => DB::raw("CONCAT(DATE(time_in), ' 23:59:59')")
                                   ]);

            if ($updatedCount > 0) {
                Log::info($updatedCount . ' entries were automatically timed out.');
            }

            return response()->json(['message' => $updatedCount . ' entries were automatically timed out successfully.']);

        } catch (\Exception $e) {
            Log::error('Auto-timeout failed: ' . $e->getMessage());
            return response()->json(['error' => 'An error occurred during the auto-timeout process.'], 500);
        }
    }
}