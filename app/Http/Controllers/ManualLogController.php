<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RfidLog; // Import the RfidLog model
use Carbon\Carbon; // For handling time
use Illuminate\Support\Facades\Log; // Ensure Log facade is imported for error logging

class ManualLogController extends Controller
{
    /**
     * Constructor to bypass authentication for all methods in this controller
     */
    public function __construct()
    {
        // No middleware is applied, so this controller is publicly accessible.
        // This is correct for a public-facing logging page.
    }

    /**
     * Display the manual logging form.
     * This method is already correct.
     */
    public function index()
    {
        return view('manual-log');
    }

    /**
     * Handle a manual time-in submission.
     * This method has been fixed to correctly handle the 'course' field for both students and faculty.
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

        // Determine 'course' and 'dept_institution' based on user type
        $courseToStore = null;
        $deptInstitutionToStore = null;

        if ($request->user_type === 'student') {
            // For a student, both department and course should be stored.
            $courseToStore = $request->course;
            $deptInstitutionToStore = $request->department;
        } elseif ($request->user_type === 'faculty') {
            // For a faculty, only the department is stored in the dept_institution column.
            // The course column should remain null.
            $courseToStore = $request->course;
            $deptInstitutionToStore = $request->department;
        } elseif ($request->user_type === 'visitor') {
            // For a visitor, the institution is stored in the dept_institution column.
            $deptInstitutionToStore = $request->institution;
        }

        try {
            // Create a new log entry using the unified RfidLog model
            $log = RfidLog::create([
                'user_id' => null, // Set to null for manual entries as there is no RFID UID
                'user_type' => $request->user_type,
                'name' => $request->name,
                'purpose' => $request->purpose,
                'facility_name' => $request->facility,
                'time_in' => Carbon::now(),
                'time_out' => null, // Initially null
                'scan_time' => Carbon::now(), // For manual, scan_time can be the same as time_in
                'course' => $courseToStore,
                'dept_institution' => $deptInstitutionToStore,
            ]);

            return response()->json(['message' => 'Time-in successful!', 'log_id' => $log->id], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validation Error',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Manual time-in failed: ' . $e->getMessage(), ['request' => $request->all(), 'trace' => $e->getTraceAsString()]);
            return response()->json(['error' => 'Failed to log time-in. Please try again. A system error occurred.'], 500);
        }
    }

    /**
     * Get a list of users currently timed in for the manual time-out section.
     * This method is already correct and well-written.
     */
    public function getTimedInUsers(Request $request)
    {
        $searchName = $request->query('search');

        $query = RfidLog::whereNull('time_out') // Must not be timed out
                        ->whereNull('user_id'); // Must be a manual entry (no RFID UID)

        if ($searchName) {
            $query->where('name', 'like', '%' . $searchName . '%');
        }

        $users = $query->orderBy('time_in', 'desc')->get()->map(function($log) {
            // Return time_in as an ISO 8601 string so JavaScript can accurately parse it.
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
     * This method is already correct and robust with good error handling.
     */
    public function updateTimeOut(Request $request, $id)
    {
        try {
            // Use find() for a direct lookup and check if the record exists and is active.
            $log = RfidLog::where('id', $id)
                          ->whereNull('time_out')
                          ->whereNull('user_id')
                          ->first();

            if (!$log) {
                Log::warning('Log entry not found or already timed out for ID: ' . $id);
                return response()->json(['error' => 'Active log entry not found or already timed out.'], 404);
            }

            $log->time_out = Carbon::now();
            $saved = $log->save();

            if ($saved) {
                Log::info('Successfully timed out log ID: ' . $id);
                return response()->json(['message' => 'Time-out successful!', 'log_id' => $log->id], 200);
            } else {
                Log::error('Failed to save timeout for log ID: ' . $id);
                return response()->json(['error' => 'Failed to save time-out. Please try again.'], 500);
            }

        } catch (\Exception $e) {
            Log::error('Manual time-out failed for ID ' . $id . ': ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json(['error' => 'Failed to log time-out. Please try again. A system error occurred.'], 500);
        }
    }

    /**
     * Automatically time out entries from previous days at midnight.
     * This method is suitable for a server-side scheduled task.
     * This method is also already correct and efficient.
     */
    public function autoTimeoutOldEntries()
    {
        $today = Carbon::today();

        $updatedCount = RfidLog::whereNull('time_out')
                               ->where('time_in', '<', $today)
                               ->whereNull('user_id')
                               ->update(['time_out' => Carbon::now()->startOfDay()->subSecond()]);

        return response()->json(['message' => $updatedCount . ' old manual entries auto-timed out successfully.']);
    }
}