<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The correct SEMIS code is 404030082. (An earlier fix had wrongly changed it to 404030092.) */
    public function up(): void
    {
        if (Schema::hasTable('school_info') && Schema::hasColumn('school_info', 'semis_code')) {
            DB::table('school_info')->where(fn ($q) => $q->whereNull('semis_code')->orWhere('semis_code', '')->orWhere('semis_code', '404030092'))
                ->update(['semis_code' => '404030082']);
        }
    }

    public function down(): void
    {
    }
};
