<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('monthly_awards')) {
            return;
        }
        Schema::create('monthly_awards', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);              // student | teacher
            $table->string('month', 7);              // 2026-11
            $table->string('subject_id', 32);
            $table->string('name');
            $table->string('label')->nullable();     // class (student) or designation (teacher) at that time
            $table->json('stats')->nullable();
            $table->boolean('manual')->default(false);
            $table->boolean('hidden')->default(false);
            $table->timestamps();

            $table->unique(['kind', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_awards');
    }
};
