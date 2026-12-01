<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('paper_formats')) {
            return;
        }
        Schema::table('paper_formats', function (Blueprint $table) {
            if (! Schema::hasColumn('paper_formats', 'class_name')) {
                $table->string('class_name', 20)->nullable();
            }
            if (! Schema::hasColumn('paper_formats', 'subject')) {
                $table->string('subject', 120)->nullable();
            }
            if (! Schema::hasColumn('paper_formats', 'question_ids')) {
                $table->json('question_ids')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('paper_formats')) {
            return;
        }
        Schema::table('paper_formats', function (Blueprint $table) {
            foreach (['class_name', 'subject', 'question_ids'] as $c) {
                if (Schema::hasColumn('paper_formats', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
