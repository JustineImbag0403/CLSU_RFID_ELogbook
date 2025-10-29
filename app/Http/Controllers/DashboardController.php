<?php

namespace App\Http\Controllers;

use App\Models\RfidLog; // Make sure this model is correctly set up
use App\Models\User;    // Make sure this model is correctly set up
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; // <-- LIKELY THE MISSING LINE
use Carbon\Carbon;                // Required for date/time manipulation

class DashboardController extends Controller
{
    /**
     * Show the dashboard view.
     */
    public function index()
    {
        return view('dashboard');
    }

    /**
     * Fetch dashboard statistics based on a selected date.
     */
    public function getDashboardStats(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $todayString = Carbon::today()->toDateString();

        // 1. Get total registered users (this is not date-dependent)
        $totalUsers = User::count();

        // 2. Get active users (ONLY if selected date is today)
        $activeNow = 0;
        if ($selectedDate == $todayString) {
            $activeNow = RfidLog::whereDate('time_in', $todayString)
                                ->whereNull('time_out')
                                ->count();
        }

        // 3. Get total log entries for the selected date
        $logsToday = RfidLog::whereDate('time_in', $selectedDate)->count();

        // 4. Get peak facility for the selected date
        $peakFacilityResult = RfidLog::select('facility_name', DB::raw('COUNT(*) as count'))
            ->whereDate('time_in', $selectedDate)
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
     * Fetch recent log records (this remains independent of the date filter).
     */
    public function getRecentLogs()
    {
        $recentLogs = RfidLog::select(
                'id', 'user_id', 'name', 'purpose', 'facility_name',
                'time_in', 'time_out', 'scan_time', 'course', 'dept_institution'
            )
            ->orderByDesc('scan_time')
            ->limit(10)
            ->get();

        $formattedLogs = $recentLogs->map(function ($log) {
            $formattedTimeIn = $log->time_in ? Carbon::parse($log->time_in)->format('h:i A') : 'N/A';
            $formattedTimeOut = $log->time_out ? Carbon::parse($log->time_out)->format('h:i A') : 'N/A';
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
     * Fetch hourly entry counts (already accepts a date).
     */
    public function getHourlyEntries(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        $allHours24Format = [
            "06", "07", "08", "09", "10", "11", "12",
            "13", "14", "15", "16", "17", "18", "19", "20", "21", "22", "23",
            "00" // 12 mn
        ];

        $facilityData = [];

        $facilities = RfidLog::select('facility_name')
                            ->whereDate('time_in', $selectedDate)
                            ->whereNotNull('time_in')
                            ->whereNotNull('facility_name')
                            ->where('facility_name', '!=', '')
                            ->distinct()
                            ->pluck('facility_name');

        foreach ($facilities as $facilityName) {
            $counts = array_fill(0, count($allHours24Format), 0);

            $hourlyLogs = RfidLog::select(
                                    DB::raw('HOUR(time_in) as hour'),
                                    DB::raw('COUNT(*) as count')
                                )
                                ->whereDate('time_in', $selectedDate)
                                ->whereNotNull('time_in')
                                ->where('facility_name', $facilityName)
                                ->groupBy(DB::raw('HOUR(time_in)'))
                                ->orderBy(DB::raw('HOUR(time_in)'))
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

    /**
     * Fetch facility usage distribution for a selected date.
     */
    public function getFacilityDistribution(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        $data = RfidLog::select('facility_name as name', DB::raw('COUNT(*) as count'))
            ->whereDate('time_in', $selectedDate)
            ->whereNotNull('facility_name')
            ->where('facility_name', '!=', '')
            ->groupBy('facility_name')
            ->orderByDesc('count')
            ->get();

        return response()->json($data);
    }

    /**
     * Fetch usage purpose distribution for a selected date AND facility.
     */
    public function getPurposeDistribution(Request $request)
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $facilityName = $request->input('facility_name'); // Get the new parameter

        // Start the query
        $query = RfidLog::select('purpose', DB::raw('COUNT(*) as count'))
            ->whereDate('time_in', $selectedDate)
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
