<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rfid_logs', function (Blueprint $table) {
            // Ensure existing columns are nullable to accommodate manual entries (no RFID UID)
            $table->string('user_id')->nullable()->change(); // RFID UID will be null for manual logs
            $table->string('name')->nullable()->change();    // Name will be provided for manual
            $table->timestamp('time_in')->nullable()->change();
            $table->timestamp('time_out')->nullable()->change();
            $table->timestamp('scan_time')->nullable()->change(); // For manual, this can be null or same as time_in

            // Add new column specifically for manual logging user type
            $table->string('user_type')->nullable()->after('user_id'); // e.g., 'student', 'faculty', 'visitor'

            // Ensure 'course_dept_institution' is nullable for manual entries (e.g., visitors)
            // This column already exists from your original model.
            $table->string('course_dept_institution')->nullable()->change();

            // Rename 'facility_name' to 'facility' for consistency with the form
            // This assumes your existing table has 'facility_name'.
            // If it's already 'facility', skip this 'renameColumn'.
            if (Schema::hasColumn('rfid_logs', 'facility_name')) {
                 $table->renameColumn('facility_name', 'facility');
            }
            // If 'facility' column also needs to be nullable:
            $table->string('facility')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rfid_logs', function (Blueprint $table) {
            // Remove the column added for manual logging
            $table->dropColumn('user_type');

            // Revert nullable constraints on other columns if necessary (careful, data loss if not null)
            // $table->string('user_id')->nullable(false)->change();
            // $table->string('name')->nullable(false)->change();
            // $table->timestamp('time_in')->nullable(false)->change();
            // $table->timestamp('time_out')->nullable(false)->change();
            // $table->timestamp('scan_time')->nullable(false)->change();
            // $table->string('course_dept_institution')->nullable(false)->change(); // Revert original status

            // Revert facility column name
            if (Schema::hasColumn('rfid_logs', 'facility')) {
                $table->renameColumn('facility', 'facility_name');
            }
        });
    }
};