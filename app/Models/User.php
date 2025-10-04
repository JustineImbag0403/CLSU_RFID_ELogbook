<?php

namespace App\Models;

// Remove if not using Laravel's default authentication, but keep for now
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable; // Keep this
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // --- CUSTOMIZATIONS FOR YOUR SCHEMA ---
    protected $primaryKey = 'uid'; // Set 'uid' as the primary key
    public $incrementing = false;  // 'uid' is not auto-incrementing
    protected $keyType = 'string';  // Primary key type is string

    protected $fillable = [
        'uid', // Allow filling the UID
        'name',
        'user_type',
        'course',
        'dept_institution',
        // 'email', // Remove if not in your users table
        // 'password', // Remove if not in your users table
    ];

    protected $hidden = [
        // 'password', // Remove if not in your users table
        // 'remember_token', // Remove if not in your users table
    ];

    // This is usually for casting attributes to native types
    protected $casts = [
        // 'email_verified_at' => 'datetime', // Remove if not in your users table
        // 'password' => 'hashed', // Remove if not in your users table
    ];

    // A user can have many RFID logs
    public function rfidLogs()
    {
        // Link 'user_id' in rfid_logs to 'uid' in users table
        return $this->hasMany(RfidLog::class, 'user_id', 'uid');
    }
}