<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('students') && ! Schema::hasColumn('students', 'gender')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('gender', 1)->nullable(); // M = boy, F = girl
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('students', 'gender')) {
            Schema::table('students', fn (Blueprint $t) => $t->dropColumn('gender'));
        }
    }
};
