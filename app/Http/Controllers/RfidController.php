<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\RfidLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RfidController extends Controller
{
    /**
     * Check if a user is registered based on RFID UID.
     * GET /api/rfid/check-registration?user_id=YOUR_RFID_UID
     * Returns "1" for registered, "0" for unregistered.
     */
    public function checkRegistration(Request $request)
    {
        $rfidUid = $request->input('user_id');

        if (!$rfidUid) {
            return response('0', 400); // Bad Request
        }

        $user = User::where('uid', $rfidUid)->first();

        if ($user) {
            return response('1'); // User registered
        } else {
            return response('0'); // User not found
        }
    }

    /**
     * Check user's last clock-in/out status for a SPECIFIC FACILITY.
     * GET /api/rfid/check-status?user_id=YOUR_RFID_UID&facility_name=YOUR_FACILITY_NAME
     * Returns "1" if currently clocked in to that facility, "0" otherwise.
     */
    public function checkStatus(Request $request)
    {
        $rfidUid = $request->input('user_id');
        $facilityName = $request->input('facility_name');

        if (!$rfidUid || !$facilityName) {
            return response('0', 400); // Bad Request if either is missing
        }

        $user = User::where('uid', $rfidUid)->first();

        if (!$user) {
            return response('0'); // User not found (effectively not clocked in)
        }

        // Find an active log for the user specifically at this facility
        $activeLogForFacility = RfidLog::where('user_id', $user->uid)
                                     ->where('facility_name', $facilityName)
                                     ->whereNull('time_out') // Must be an active session
                                     ->orderBy('time_in', 'desc') // Get the latest potential active one
                                     ->first();

        // A user is "clocked in" in THIS facility if there is an active log for it
        if ($activeLogForFacility) {
            return response('1'); // User is currently clocked in at THIS facility
        } else {
            return response('0'); // User is clocked out from THIS facility or has no records for it
        }
    }
    
    /**
     * Get user's last time-in information for a SPECIFIC FACILITY.
     * GET /api/rfid/last-scan-info?user_id=YOUR_RFID_UID&facility_name=YOUR_FACILITY_NAME
     * Returns JSON with is_clocked_in and the last_time_in.
     * * *** FIX APPLIED HERE: Returns 404 if no active log is found. ***
     */
    public function getLastScanInfo(Request $request)
    {
        $rfidUid = $request->input('user_id');
        $facilityName = $request->input('facility_name');

        if (!$rfidUid || !$facilityName) {
            return response()->json(['error' => 'User ID and Facility Name are required'], 400);
        }

        $activeLog = RfidLog::where('user_id', $rfidUid)
                               ->where('facility_name', $facilityName)
                               ->whereNull('time_out')
                               ->orderBy('time_in', 'desc')
                               ->first();

        if ($activeLog) {
            // Case 1: Active log found. Return 200 OK. Arduino will proceed to Time-Out.
            return response()->json([
                'is_clocked_in' => true,
                'last_time_in' => $activeLog->time_in,
            ], 200);
        } else {
            // Case 2: No active log found. Return 404 Not Found. 
            // This correctly tells the Arduino to proceed with Time-In/Menu logic.
            return response()->json([
                'is_clocked_in' => false,
                'last_time_in' => null,
            ], 404); // <-- CRITICAL FIX: Changed from 200 to 404
        }
    }


    /**
     * Get user details based on RFID UID.
     * GET /api/rfid/user-details?user_id=YOUR_RFID_UID
     */
    public function getuserDetails(Request $request)
    {
        $rfidUid = $request->input('user_id');

        if (!$rfidUid) {
            return response()->json(['error' => 'User ID is required'], 400);
        }

        $user = User::where('uid', $rfidUid)->first();

        if ($user) {
            return response()->json([
                'name' => $user->name,
                'user_type' => $user->user_type,
                'course' => $user->course,
                'dept_institution' => $user->dept_institution,
            ]);
        } else {
            return response()->json(['error' => 'User not found'], 404);
        }
    }

    /**
     * Handle RFID scan process (clock-in or clock-out).
     * POST /api/rfid/process-scan
     */
    public function handleScan(Request $request)
    {
        try {
            // 1. Validate incoming request data
            $request->validate([
                'user_id' => 'required|string',
                'purpose' => 'required|string',
                'scan_time' => 'required|date_format:Y-m-d H:i:s',
                'is_time_out' => 'required|boolean',
                'facility_name' => 'required|string',
                'user_type' => 'required|string',
                'course' => 'nullable|string',
                'dept_institution' => 'nullable|string',
            ]);

            $rfidUid = $request->input('user_id');
            $purpose = $request->input('purpose');
            $scanTime = Carbon::parse($request->input('scan_time'));
            $isTimeOut = (bool)$request->input('is_time_out');
            $facilityName = $request->input('facility_name');
            $userType = $request->input('user_type');
            $course = $request->input('course');
            $deptInstitution = $request->input('dept_institution');


            // Use a database transaction for atomicity
            return DB::transaction(function () use ($rfidUid, $purpose, $scanTime, $isTimeOut, $facilityName, $userType, $course, $deptInstitution) {
                // Find the user by their RFID UID
                $user = User::where('uid', $rfidUid)->first();

                if (!$user) {
                    return response()->json(['message' => 'User not registered'], 404);
                }

                // Retrieve user details from the User model
                $userName = $user->name;
                $userTypeFetched = $user->user_type;
                $courseFetched = $user->course;
                $deptInstitutionFetched = $user->dept_institution;
                $logUserIdValue = $user->uid;


                // Handle Time-Out scenario
                if ($isTimeOut) {
                    $activeLog = RfidLog::where('user_id', $logUserIdValue)
                                         ->where('facility_name', $facilityName)
                                         ->whereNull('time_out')
                                         ->orderBy('time_in', 'desc')
                                         ->first();

                    if ($activeLog) {
                        $activeLog->time_out = $scanTime;
                        $activeLog->save();
                        return response()->json(['message' => 'User ' . $userName . ' clocked out successfully from ' . $facilityName], 200);
                    } else {
                        return response()->json(['message' => 'Error: No active time-in session found for ' . $userName . ' at ' . $facilityName . '. Please clock in first.'], 400);
                    }
                }
                // Handle Time-In scenario
                else {
                    $existingActiveLog = RfidLog::where('user_id', $logUserIdValue)
                                                     ->where('facility_name', $facilityName)
                                                     ->whereNull('time_out')
                                                     ->orderBy('time_in', 'desc')
                                                     ->first();

                    if ($existingActiveLog) {
                        $existingTimeIn = Carbon::parse($existingActiveLog->time_in);
                        
                        // Check if the existing log is from a previous day
                        if (!$existingTimeIn->isSameDay($scanTime)) {
                            Log::info('Overnight session detected. Auto-clocking out user.', [
                                'existing_log_time_in' => $existingActiveLog->time_in,
                                'new_scan_time' => $scanTime,
                            ]);

                            // Step 1: Automatically clock out the old session at 11:59:59 PM of its original day
                            $autoClockOutTime = Carbon::parse($existingActiveLog->time_in)->endOfDay();
                            $existingActiveLog->time_out = $autoClockOutTime;
                            $existingActiveLog->save();

                            // Step 2: Create a new log entry for the current clock-in
                            RfidLog::create([
                                'user_id' => $logUserIdValue,
                                'name' => $userName,
                                'user_type' => $userTypeFetched,
                                'course' => $courseFetched,
                                'dept_institution' => $deptInstitutionFetched,
                                'purpose' => $purpose,
                                'facility_name' => $facilityName,
                                'time_in' => $scanTime,
                                'time_out' => null,
                                'scan_time' => $scanTime,
                            ]);
                            
                            return response()->json(['message' => 'User clocked in successfully to ' . $facilityName . '.']);
                        } else {
                            // User is already clocked in today, prevent duplicate clock-in
                            return response()->json(['message' => 'User ' . $userName . ' is already clocked in today for ' . $facilityName . '. Please clock out from this facility first.'], 400);
                        }
                    } else {
                        // No active log exists, create a new one
                        RfidLog::create([
                            'user_id' => $logUserIdValue,
                            'name' => $userName,
                            'user_type' => $userTypeFetched,
                            'course' => $courseFetched,
                            'dept_institution' => $deptInstitutionFetched,
                            'purpose' => $purpose,
                            'facility_name' => $facilityName,
                            'time_in' => $scanTime,
                            'time_out' => null,
                            'scan_time' => $scanTime,
                        ]);

                        return response()->json(['message' => 'User ' . $userName . ' clocked in successfully to ' . $facilityName . '.']);
                    }
                }
            }); // End DB::transaction
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation Error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error in RfidController@handleScan: ' . $e->getMessage(), ['trace' => $e->getTraceAsString(), 'request' => $request->all()]);
            return response()->json(['message' => 'An internal server error occurred.'], 500);
        }
    }
}
