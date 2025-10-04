<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dashboard extends Model
{
    use HasFactory;

    protected $table = 'rfid_logs'; // Specify the table name
    // If your primary key is not 'id' or is not auto-incrementing, you might need:
    // protected $primaryKey = 'your_primary_key_column';
    // public $incrementing = false;
    // protected $keyType = 'string';

    // Disable Laravel's default timestamps if your table doesn't have 'created_at' and 'updated_at' columns
    public $timestamps = false;
}