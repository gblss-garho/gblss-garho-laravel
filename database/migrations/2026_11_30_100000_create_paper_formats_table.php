<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('paper_formats')) {
            return;
        }
        Schema::create('paper_formats', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->string('exam_title', 150)->default('Monthly Test');
            $table->string('duration', 50)->default('1 Hour');
            $table->string('medium', 10)->nullable();
            $table->text('instructions')->nullable();
            $table->json('counts');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_formats');
    }
};
