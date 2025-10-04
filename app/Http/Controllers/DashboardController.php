<?php

namespace App\Http\Controllers;

use App\Models\RfidLog; // Make sure this model is correctly set up for your logs table
use App\Models\User; // Assuming you might use this for total registered users
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon; // Import Carbon for date/time manipulation

class DashboardController extends Controller
{
    /**
     * Show the dashboard view.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        return view('dashboard');
    }

    /**
     * Fetch dashboard statistics (total users, total logs).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDashboardStats()
    {
        // Get total number of registered users from the 'users' table
        $totalUsers = User::count();

        // Get total number of log entries
        $totalLogs = RfidLog::count();

        return response()->json([
            'totalUsers' => $totalUsers,
            'totalLogs' => $totalLogs
        ]);
    }

    /**
     * Fetch recent log records, limited to 10 for dashboard table.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRecentLogs()
    {
        $recentLogs = RfidLog::select(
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
            ->orderByDesc('scan_time') // Order by the actual scan time
            ->limit(10) // Changed limit to 10 as per client-side script comment
            ->get();

        $formattedLogs = $recentLogs->map(function ($log) {
            // Ensure time_in, time_out, and scan_time are Carbon instances if they are dates/datetimes in DB
            // (Laravel usually handles this if you set $casts in your RfidLog model)
            // protected $casts = ['time_in' => 'datetime', 'time_out' => 'datetime', 'scan_time' => 'datetime'];

            $formattedTimeIn = $log->time_in ? Carbon::parse($log->time_in)->format('h:i A') : 'N/A';
            $formattedTimeOut = $log->time_out ? Carbon::parse($log->time_out)->format('h:i A') : 'N/A';
            // Use scan_time for the 'date' column in the logs table display
            $formattedDate = $log->scan_time ? Carbon::parse($log->scan_time)->format('Y-m-d') : 'N/A';

            return [
                'id' => $log->id,
                'user_id' => $log->user_id,
                'name' => $log->name,
                'course' => $log->course ?? 'N/A',
                'dept_institution' => $log->dept_institution ?? 'N/A', // Mapped as 'dept_institution' for consistency with model, but front-end expects 'college'
                // Ensure your frontend JS uses `log.dept_institution` or change this key to `college`
                // if you strictly need `college` in the JSON response. I recommend `dept_institution`.
                'time_in' => $formattedTimeIn,
                'time_out' => $formattedTimeOut,
                'date' => $formattedDate,
                'purpose' => $log->purpose ?? 'N/A',
                'facility_name' => $log->facility_name ?? 'N/A'
            ];
        });

        return response()->json($formattedLogs);
    }

    /**
     * Fetch hourly entry counts per facility for a given date, based on 'time_in'.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHourlyEntries(Request $request)
    {
        // Default to today's date if not provided in the request
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        // Define the 24-hour format hours array to match the frontend's labels and order
        // Frontend labels: ["06 am", "07 am", ..., "11 pm", "12 mn"]
        // Corresponding 24-hour integers: 06, 07, ..., 23, 00 (for midnight)
        $allHours24Format = [
            "06", "07", "08", "09", "10", "11", "12", // AM hours + 12nn
            "13", "14", "15", "16", "17", "18", "19", "20", "21", "22", "23", // PM hours
            "00" // 12 mn
        ];

        $facilityData = [];

        // Get unique facility names that have entries for the selected date
        $facilities = RfidLog::select('facility_name')
                            ->whereDate('time_in', $selectedDate) // Filter by time_in date
                            ->whereNotNull('time_in') // Only consider entries with a valid time_in
                            ->whereNotNull('facility_name')
                            ->where('facility_name', '!=', '')
                            ->distinct()
                            ->pluck('facility_name'); // Get just the names as a simple array

        foreach ($facilities as $facilityName) {
            // Initialize counts for all hours to 0
            $counts = array_fill(0, count($allHours24Format), 0);

            // Query to get hourly counts for each specific facility based on time_in
            $hourlyLogs = RfidLog::select(
                                    DB::raw('HOUR(time_in) as hour'), // Extract hour from time_in
                                    DB::raw('COUNT(*) as count')
                                )
                                ->whereDate('time_in', $selectedDate) // Filter by time_in date
                                ->whereNotNull('time_in') // Only consider entries with a valid time_in
                                ->where('facility_name', $facilityName)
                                ->groupBy(DB::raw('HOUR(time_in)')) // Group by hour of time_in
                                ->orderBy(DB::raw('HOUR(time_in)')) // Order by hour for consistent mapping
                                ->get();

            foreach ($hourlyLogs as $row) {
                $hour24 = str_pad($row->hour, 2, '0', STR_PAD_LEFT);
                $hourIndex = array_search($hour24, $allHours24Format);
                if ($hourIndex !== false) {
                    $counts[$hourIndex] = (int)$row->count;
                }
            }
            $facilityData[] = ['name' => $facilityName, 'counts' => $counts];
        }

        return response()->json($facilityData);
    }
}