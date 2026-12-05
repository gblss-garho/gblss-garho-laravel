<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The school's SEMIS code is 404030092 (it had been saved as 404030082). */
    public function up(): void
    {
        if (Schema::hasTable('school_info') && Schema::hasColumn('school_info', 'semis_code')) {
            DB::table('school_info')->where(fn ($q) => $q->whereNull('semis_code')->orWhere('semis_code', '')->orWhere('semis_code', '404030082'))
                ->update(['semis_code' => '404030092']);
        }
    }

    public function down(): void
    {
    }
};
