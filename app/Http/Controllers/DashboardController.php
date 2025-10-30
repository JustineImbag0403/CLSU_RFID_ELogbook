<?php

namespace App\Http\Controllers;

use App\Models\RfidLog; // Make sure this model is correctly set up
use App\Models\User; // Make sure this model is correctly set up
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; // Required for database raw expressions (like COUNT, HOUR)
use Carbon\Carbon; // Required for date/time manipulation

class DashboardController extends Controller
{
    /**
     * Show the dashboard view.
     */
    public function index()
    {
        // This simply loads the 'dashboard' blade view.
        return view('dashboard');
    }

    /**
     * Fetch dashboard statistics based on a selected date.
     */
    public function getDashboardStats(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $todayString = Carbon::today()->toDateString();

        // --- Date Range Setup ---
        // Define start and end of the selected day for robust filtering
        $startOfDay = Carbon::parse($selectedDate)->startOfDay();
        $endOfDay = Carbon::parse($selectedDate)->endOfDay();

        // 1. Get total registered users (this is not date-dependent)
        $totalUsers = User::count();

        // 2. Get active users (ONLY if selected date is today)
        $activeNow = 0;
        if ($selectedDate == $todayString) {
            $activeNow = RfidLog::whereDate('time_in', $todayString) // Keeping whereDate here as it works for simple check
                                ->whereNull('time_out')
                                ->count();
        }

        // 3. Get total log entries for the selected date (Robust count)
        $logsToday = RfidLog::whereBetween('time_in', [$startOfDay, $endOfDay])->count();

        // 4. Get peak facility (most used) for the selected date
        $peakFacilityResult = RfidLog::select('facility_name', DB::raw('COUNT(*) as count'))
            ->whereBetween('time_in', [$startOfDay, $endOfDay]) // Using whereBetween for full day
            ->whereNotNull('facility_name')
            ->where('facility_name', '!=', '')
            ->groupBy('facility_name')
            ->orderByDesc('count')
            ->first();

        $peakFacility = $peakFacilityResult ? $peakFacilityResult->facility_name : 'N/A';

        return response()->json([
            'totalUsers' => $totalUsers,
            'activeNow' => $activeNow,
            'logsToday' => $logsToday,
            'peakFacility' => $peakFacility
        ]);
    }

    /**
     * Fetch recent log records (REVERTED to show latest 10 logs regardless of date filter).
     */
    public function getRecentLogs(Request $request)
    {
        // Query to get the 10 most recent logs based on scan_time, globally
        $query = RfidLog::select(
                'id', 'user_id', 'name', 'purpose', 'facility_name',
                'time_in', 'time_out', 'scan_time', 'course', 'dept_institution'
            );

        $recentLogs = $query->orderByDesc('scan_time')
            ->limit(10)
            ->get();

        $formattedLogs = $recentLogs->map(function ($log) {
            // Format time in/out to 12-hour AM/PM format
            $formattedTimeIn = $log->time_in ? Carbon::parse($log->time_in)->format('h:i A') : 'N/A';
            $formattedTimeOut = $log->time_out ? Carbon::parse($log->time_out)->format('h:i A') : 'N/A';
            // Extract the date from scan_time
            $formattedDate = $log->scan_time ? Carbon::parse($log->scan_time)->format('Y-m-d') : 'N/A';

            return [
                'id' => $log->id,
                'user_id' => $log->user_id,
                'name' => $log->name,
                'course' => $log->course ?? 'N/A',
                'dept_institution' => $log->dept_institution ?? 'N/A',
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
     * Fetch hourly entry counts, broken down by facility, for a selected date.
     */
    public function getHourlyEntries(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        // --- Date Range Setup ---
        $startOfDay = Carbon::parse($selectedDate)->startOfDay();
        $endOfDay = Carbon::parse($selectedDate)->endOfDay();

        // Define the full 24-hour range for graphing, starting at 06:00
        $allHoursRaw = array_merge(range(6, 23), range(0, 5));

        // Map raw hours to two-digit string format and re-index the array
        $allHours24Format = array_values(array_map(function($hour) {
            return str_pad($hour, 2, '0', STR_PAD_LEFT);
        }, $allHoursRaw));

        $facilityData = [];

        // Get all facilities that had entries on the selected date AND have a non-empty name
        $facilities = RfidLog::select('facility_name')
                            ->whereBetween('time_in', [$startOfDay, $endOfDay])
                            ->whereNotNull('time_in')
                            ->whereNotNull('facility_name')
                            ->where('facility_name', '!=', '')
                            ->distinct()
                            ->pluck('facility_name');

        foreach ($facilities as $facilityName) {
            // Initialize counts array with zeros for all hours, keyed 0 to 23
            $counts = array_fill(0, count($allHours24Format), 0);

            $hourlyLogs = RfidLog::select(
                                    // Extract hour (0-23) from time_in - this requires time_in to be a valid DATETIME
                                    DB::raw('HOUR(time_in) as hour'),
                                    DB::raw('COUNT(*) as count')
                                )
                                ->whereBetween('time_in', [$startOfDay, $endOfDay])
                                ->whereNotNull('time_in')
                                ->where('facility_name', $facilityName)
                                ->groupBy(DB::raw('HOUR(time_in)'))
                                ->orderBy(DB::raw('HOUR(time_in)'))
                                ->get();

            foreach ($hourlyLogs as $row) {
                // Format the hour to a two-digit string (e.g., 9 -> '09')
                $hour24 = str_pad($row->hour, 2, '0', STR_PAD_LEFT);
                // Find the correct index in the predefined hour array
                $hourIndex = array_search($hour24, $allHours24Format);
                if ($hourIndex !== false) {
                    $counts[$hourIndex] = (int)$row->count;
                }
            }
            // Add data for the current facility
            $facilityData[] = ['name' => $facilityName, 'counts' => $counts];
        }

        return response()->json($facilityData);
    }

    /**
     * Fetch facility usage distribution for a selected date (for a pie/donut chart).
     */
    public function getFacilityDistribution(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        // --- Date Range Setup ---
        $startOfDay = Carbon::parse($selectedDate)->startOfDay();
        $endOfDay = Carbon::parse($selectedDate)->endOfDay();

        $data = RfidLog::select(
                'facility_name as name',
                DB::raw('COUNT(*) as count')
            )
            ->whereBetween('time_in', [$startOfDay, $endOfDay])
            ->whereNotNull('facility_name')
            ->where('facility_name', '!=', '')
            ->groupBy('facility_name')
            ->orderByDesc('count')
            ->get();

        return response()->json($data);
    }

    /**
     * Fetch usage purpose distribution for a selected date AND facility.
     * The new parameter 'facility_name' allows filtering by a specific facility or 'all'.
     */
    public function getPurposeDistribution(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $facilityName = $request->input('facility_name');

        // --- Date Range Setup ---
        $startOfDay = Carbon::parse($selectedDate)->startOfDay();
        $endOfDay = Carbon::parse($selectedDate)->endOfDay();

        // Start the query
        $query = RfidLog::select('purpose', DB::raw('COUNT(*) as count'))
            ->whereBetween('time_in', [$startOfDay, $endOfDay])
            ->whereNotNull('purpose')
            ->where('purpose', '!=', '');

        // Conditionally add the facility filter
        // If facilityName is provided and is not 'all', add the where clause
        if ($facilityName && $facilityName !== 'all') {
            $query->where('facility_name', $facilityName);
        }

        // Finish the query and get the data
        $data = $query->groupBy('purpose')
            ->orderByDesc('count')
            ->get();

        return response()->json($data);
    }
}
