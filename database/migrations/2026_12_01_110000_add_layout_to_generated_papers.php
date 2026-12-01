<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('generated_papers') && ! Schema::hasColumn('generated_papers', 'layout')) {
            Schema::table('generated_papers', function (Blueprint $table) {
                $table->json('layout')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('generated_papers') && Schema::hasColumn('generated_papers', 'layout')) {
            Schema::table('generated_papers', function (Blueprint $table) {
                $table->dropColumn('layout');
            });
        }
    }
};
