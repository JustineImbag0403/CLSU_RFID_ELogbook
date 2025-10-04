<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable; // <-- IMPORTANT: Add this import

class Admin extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'admin'; // Correctly specifies the table name

    protected $fillable = [
        'name',
        'email',
        'password',
    ];
      protected $hidden = [ // <-- IMPORTANT: Add this to hide password
        'password',
    ];

    protected $casts = [ // <-- IMPORTANT: Add this for automatic password hashing
        'email_verified_at' => 'datetime',
        'password' => 'hashed', // This will automatically hash incoming passwords for 'password' column
    ];
}