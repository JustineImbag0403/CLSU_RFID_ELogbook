<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RfidController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogController; // Make sure this is present and correct
use App\Http\Controllers\ManualLogController; // <-- ADDED
use App\Http\Controllers\RegisteredUserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// --- Authenticated User Route (typically only one) ---
// This route requires Sanctum authentication
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// --- RFID API ROUTES ---
Route::get('/rfid/user-details', [RfidController::class, 'getUserDetails']);
Route::get('/rfid/check-registration', [RfidController::class, 'checkRegistration']);
Route::get('/rfid/check-status', [RfidController::class, 'checkStatus']);
Route::post('/rfid/process-scan', [RfidController::class, 'handleScan']);

// --- TEST ROUTE ---
Route::get('/test-route', function () {
    return 'Test route is working!';
});

// --- DASHBOARD API ROUTES ---
Route::get('/dashboard-stats', [DashboardController::class, 'getDashboardStats']);
Route::get('/recent-logs', [DashboardController::class, 'getRecentLogs']);
Route::get('/hourly-entries', [DashboardController::class, 'getHourlyEntries']);
Route::get('/rfid/last-scan-info', [App\Http\Controllers\RfidController::class, 'getLastScanInfo']);
Route::get('/facility-distribution', [DashboardController::class, 'getFacilityDistribution']);
Route::get('/purpose-distribution', [DashboardController::class, 'getPurposeDistribution']);
Route::get('/rfid/get-last-scan', [App\Http\Controllers\RfidController::class, 'getLastScanInfo']);

// --- AUTO-TIMEOUT ROUTE ---
Route::post('/auto-timeout-entries', [ManualLogController::class, 'autoTimeoutOldEntries']); // <-- ADDED

// --- LOGS API ROUTES ---

// This is the new API route for fetching all logs for the logs page
Route::get('/all-logs', [LogController::class, 'getAllLogsApi']); // KEEP THIS ONE

//REGISTER USER API ROUTES
Route::post('/register-user', [UserController::class, 'registerUser']);

// All API routes for managing users are grouped and protected by the 'auth:admin' middleware.
Route::get('/registered-users', [RegisteredUserController::class, 'index']); //list with search/pagination
Route::post('/registered-users', [RegisteredUserController::class, 'store']); // create
Route::put('/registered-users/{id}', [RegisteredUserController::class, 'update']); // update
