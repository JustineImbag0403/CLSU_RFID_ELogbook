<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RfidLog extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rfid_logs';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_type',
        'name',
        'course',
        'purpose',
        'facility_name',
        'time_in',
        'time_out',
        'scan_time',
        'dept_institution',
    ];

    protected $casts = [
        'time_in' => 'datetime',
        'time_out' => 'datetime',
        'scan_time' => 'datetime',
    ];

    // Define the relationship to User model (your main users table)
    public function user()
    {
        // Link 'user_id' in rfid_logs to 'uid' in users table
        // This relationship will return null for manual entries (where user_id is null)
        return $this->belongsTo(User::class, 'user_id', 'uid');
    }
}