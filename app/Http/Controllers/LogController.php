<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RfidLog;
use Carbon\Carbon; // For easier date/time manipulation

class LogController extends Controller
{
    public function index()
    {
        // Select all necessary columns directly
        $rfidLogs = RfidLog::select(
                'id',
                'user_id',
                'name',
                'purpose',
                'facility_name',
                'time_in',
                'time_out',
                'scan_time', // It's good to include scan_time if 'date' is derived from time_in
                'course',           // <--- SELECT THE NEW 'course' COLUMN
                'dept_institution'  // <--- SELECT THE NEW 'dept_institution' COLUMN
            )
            ->get(); // Fetch all logs

        $logs = $rfidLogs->map(function ($row) {
            // Carbon instances from casts simplify formatting
            // Make sure your RfidLog model has casts for 'time_in', 'time_out', 'scan_time'
            $timeInObj = $row->time_in;
            $timeOutObj = $row->time_out;
            $scanTimeObj = $row->scan_time; // Using scan_time for consistency with the dashboard for 'date'

            // No need to split course_dept_institution anymore
            // It's already in separate columns
            // $courseDeptInstitution = $row->course_dept_institution;
            // $parts = explode('/', $courseDeptInstitution);
            // $course = $parts[0] ?? null;
            // $department = $parts[1] ?? $courseDeptInstitution;

            return [
                'id' => $row->id,
                'uid' => $row->user_id,
                'username' => $row->name,
                'course' => $row->course ?? 'N/A', // <--- Directly use $row->course
                'department' => $row->dept_institution ?? 'N/A', // <--- Directly use $row->dept_institution
                'time' => $timeInObj ? $timeInObj->format('h:i A') : 'N/A', // Changed null to 'N/A' for consistency
                'time_out' => $timeOutObj ? $timeOutObj->format('h:i A') : 'N/A', // Changed null to 'N/A' for consistency
                'date' => $scanTimeObj ? $scanTimeObj->format('Y-m-d') : 'N/A', // Using scan_time for the date field
                'purpose' => $row->purpose ?? 'N/A', // Added null coalescing
                'facility' => $row->facility_name ?? 'N/A' // Added null coalescing
            ];
        })->toArray(); // Convert the collection back to an array for JSON encoding

        return view('logs', compact('logs'));
    }

    /**
     * API endpoint to fetch all log records.
     * This will be used by the frontend JavaScript for polling.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllLogsApi()
    {
        $rfidLogs = RfidLog::select(
                'id',
                'user_id',
                'name',
                'purpose',
                'facility_name',
                'time_in',
                'time_out',
                'scan_time',
                'course',
                'dept_institution'
            )
            ->orderByDesc('scan_time') // Order by scan_time for consistency, newest first
            ->get();

        $logs = $rfidLogs->map(function ($row) {
            $timeInObj = $row->time_in;
            $timeOutObj = $row->time_out;
            $scanTimeObj = $row->scan_time;

            return [
                'id' => $row->id,
                'uid' => $row->user_id,
                'username' => $row->name,
                'course' => $row->course ?? 'N/A',
                'department' => $row->dept_institution ?? 'N/A',
                'time' => $timeInObj ? $timeInObj->format('h:i A') : 'N/A',
                'time_out' => $timeOutObj ? $timeOutObj->format('h:i A') : 'N/A',
                'date' => $scanTimeObj ? $scanTimeObj->format('Y-m-d') : 'N/A',
                'purpose' => $row->purpose ?? 'N/A',
                'facility' => $row->facility_name ?? 'N/A'
            ];
        })->toArray();

        return response()->json($logs);
    }
}