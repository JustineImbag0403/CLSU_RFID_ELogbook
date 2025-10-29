<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AutoTimeoutUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:manual-auto-timeout'; // Changed signature for clarity

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically times out manual log entries that forgot to log out at the end of the day.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Define the timeout timestamp for the current server date
        $timeoutTime = Carbon::now()->endOfDay();
        $todayDate = Carbon::now()->toDateString();
        
        // --- MODIFIED QUERY LOGIC HERE ---
        // Query the database for open entries that are suspected to be MANUAL LOGS
        // Criteria: 1. time_out is NULL 
        //           2. time_in date is TODAY
        //           3. user_id is NULL (The key modification for manual logs)
        $entriesToTimeout = DB::table('logs')
                            ->whereNull('time_out')
                            ->whereDate('time_in', $todayDate)
                            ->whereNull('user_id') // <--- THIS IS THE KEY MODIFICATION
                            ->get();

        $count = 0;
        
        // Update the records
        foreach ($entriesToTimeout as $entry) {
            DB::table('logs')
                ->where('id', $entry->id)
                ->update(['time_out' => $timeoutTime]);
            $count++;
        }

        if ($count > 0) {
            $this->info("✅ Nightly MANUAL Log Auto-Timeout: {$count} entries were timed out at {$timeoutTime->format('H:i:s')}.");
        } else {
            $this->info("💤 Nightly MANUAL Log Auto-Timeout: No open manual logs found for {$todayDate}.");
        }
        
        return Command::SUCCESS;
    }
}