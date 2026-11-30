<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('generated_papers')) {
        Schema::create('generated_papers', function (Blueprint $table) {
            $table->id();
            $table->string('class_name');
            $table->string('subject');
            $table->enum('medium', ['sindhi', 'urdu', 'english'])->default('sindhi');
            $table->enum('direction', ['rtl', 'ltr'])->default('rtl');
            // teachers.id is a string(32) key, so this is a plain nullable column (no foreign key).
            $table->string('teacher_id', 32)->nullable()->index();
            $table->string('exam_title');
            $table->string('version_label')->default('Set A');
            $table->date('exam_date')->nullable();
            $table->string('duration')->default('1 Hour');
            $table->decimal('total_marks', 6, 2);
            $table->decimal('passing_marks', 6, 2)->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
        }

        if (! Schema::hasTable('generated_paper_items')) {
        Schema::create('generated_paper_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('generated_paper_id')->constrained('generated_papers')->cascadeOnDelete();
            $table->foreignId('paper_question_id')->constrained('paper_questions')->cascadeOnDelete();
            $table->integer('sort_order')->default(1);
            $table->decimal('marks', 5, 2);
            $table->timestamps();
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_paper_items');
        Schema::dropIfExists('generated_papers');
    }
};
