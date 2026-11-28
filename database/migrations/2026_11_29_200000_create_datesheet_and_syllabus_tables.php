<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('date_sheets', function (Blueprint $t) {
            $t->id();
            $t->string('title', 120);
            $t->text('notes')->nullable();
            $t->boolean('published')->default(false);
            $t->timestamps();
        });

        Schema::create('date_sheet_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('date_sheet_id')->constrained('date_sheets')->cascadeOnDelete();
            $t->string('class_name', 10);
            $t->date('paper_date');
            $t->string('subject', 60);
            $t->string('time_text', 30)->nullable();
            $t->string('note', 120)->nullable();
            $t->timestamps();
            $t->index(['date_sheet_id', 'class_name', 'paper_date']);
        });

        Schema::create('syllabi', function (Blueprint $t) {
            $t->id();
            $t->string('class_name', 10);
            $t->string('subject', 60);
            $t->string('term', 30);
            $t->text('content');
            $t->timestamps();
            $t->unique(['class_name', 'subject', 'term']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('date_sheet_entries');
        Schema::dropIfExists('date_sheets');
        Schema::dropIfExists('syllabi');
    }
};
