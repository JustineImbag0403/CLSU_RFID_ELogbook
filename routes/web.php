<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ManualLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\AuthManager;
use App\Http\Controllers\ForgotPassManager;
use App\Http\Controllers\RfidController;
use App\Http\Controllers\RegisteredUserController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Make the login page the default/root page
Route::get('/', [AuthManager::class, 'login'])->name('login'); // This sets the root URL to your login page

// You have duplicate '/login' routes. Remove one. Keep the one that uses AuthManager.
// Route::get('/login', function () {
//     return view('auth.login'); // Assuming a login view in auth folder
// })->name('login'); // REMOVE THIS DUPLICATE OR COMMENT IT OUT

// Keep this one if you want to explicitly define /login as well
Route::get('/login', [AuthManager::class, 'login'])->name('login');

Route::post('login', [AuthManager::class, 'loginPost'])->name('login.post');

Route::get('/signup', [AuthManager::class, 'signup'])->name('signup');
Route::post('signup', [AuthManager::class, 'signupPost'])->name('signup.post');

Route::get('/logout', [AuthManager::class, 'logout'])->name('logout');

Route::get('/forgot-password', [ForgotPassManager::class, 'ForgotPass'])->name('forgotpassword');
Route::post('/forgot-password', [ForgotPassManager::class, 'ForgotPassPost'])->name('forgot.password.post'); // Handles forgot password submission

Route::get('/reset-password/{token}', [ForgotPassManager::class, 'ResetPass'])->name('resetpassword'); // Assuming you have a ResetPass method in ForgotPassManager
Route::post('/reset-password', [ForgotPassManager::class, 'ResetPassPost'])->name('reset.password.post'); // Handles reset password submission



Route::middleware(['auth:admin'])->group(function () { // Apply 'admin' guard middleware
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/manual-log', [ManualLogController::class, 'index'])->name('manual.index');
    Route::post('/manual-log/time-in', [ManualLogController::class, 'storeTimeIn'])->name('manual.time_in');
    Route::get('/manual-log/timed-in-users', [ManualLogController::class, 'getTimedInUsers'])->name('manual.timed_in_users');
    Route::post('/manual-log/time-out/{id}', [ManualLogController::class, 'updateTimeOut'])->name('manual.time_out');
    Route::get('/logs', [LogController::class, 'index'])->name('logs');
});

// This route returns the blade view for the registered users page.
Route::get('/registered-users', [RegisteredUserController::class, 'index']) ->name('registered-users');
