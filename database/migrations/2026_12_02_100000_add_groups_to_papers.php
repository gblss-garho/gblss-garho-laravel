<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('generated_paper_items') && ! Schema::hasColumn('generated_paper_items', 'group_key')) {
            Schema::table('generated_paper_items', function (Blueprint $table) {
                $table->string('group_key', 20)->nullable();
            });
        }
        if (Schema::hasTable('paper_formats') && ! Schema::hasColumn('paper_formats', 'layout')) {
            Schema::table('paper_formats', function (Blueprint $table) {
                $table->json('layout')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('generated_paper_items', 'group_key')) {
            Schema::table('generated_paper_items', fn (Blueprint $t) => $t->dropColumn('group_key'));
        }
        if (Schema::hasColumn('paper_formats', 'layout')) {
            Schema::table('paper_formats', fn (Blueprint $t) => $t->dropColumn('layout'));
        }
    }
};
