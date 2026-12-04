<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** School location for Time In/Out: lat 24.305537, lng 67.606235, radius 300 m. */
    public function up(): void
    {
        if (! Schema::hasTable('school_info') || ! Schema::hasColumn('school_info', 'school_lat')) {
            return;
        }
        $row = ['school_lat' => '24.305537', 'school_lng' => '67.606235', 'attendance_radius' => '300'];
        if (DB::table('school_info')->where('id', 1)->exists()) {
            DB::table('school_info')->where('id', 1)->update($row);
        }
    }

    public function down(): void
    {
    }
};
