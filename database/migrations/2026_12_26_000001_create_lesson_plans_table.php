<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('teacher_name')->nullable();
            $table->string('class_name', 20)->index();
            $table->string('subject', 100);
            $table->date('plan_date')->index();
            $table->string('topic', 200);
            $table->string('duration', 40)->nullable();
            $table->text('slos')->nullable();
            $table->text('materials')->nullable();
            $table->text('introduction')->nullable();
            $table->text('activities')->nullable();
            $table->text('assessment')->nullable();
            $table->text('homework')->nullable();
            $table->text('reflection')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plans');
    }
};
