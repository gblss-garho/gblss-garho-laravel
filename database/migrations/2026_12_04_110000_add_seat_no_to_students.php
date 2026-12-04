<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'seat_no')) {
            Schema::table('students', function (Blueprint $table) {
                $table->unsignedSmallInteger('seat_no')->nullable();
            });
        }
        // give the current students their seat numbers straight away (601.., 701.., 801..)
        try {
            app(\App\Services\SeatNumbers::class)->assignAll(false);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('students', 'seat_no')) {
            Schema::table('students', fn (Blueprint $table) => $table->dropColumn('seat_no'));
        }
    }
};
