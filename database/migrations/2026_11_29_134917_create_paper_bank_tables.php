<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('paper_chapters', function (Blueprint $table) {
            $table->id();
            $table->string('class_name');
            $table->string('subject');
            $table->enum('medium', ['sindhi', 'urdu', 'english'])->default('sindhi');
            $table->enum('direction', ['rtl', 'ltr'])->default('rtl');
            $table->integer('chapter_number')->default(1);
            $table->string('title');
            $table->timestamps();
        });

        Schema::create('paper_questions', function (Blueprint $table) {
            $table->id();
            $table->string('class_name');
            $table->string('subject');
            $table->foreignId('paper_chapter_id')->nullable()->constrained('paper_chapters')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->enum('type', ['mcq', 'short', 'long', 'fill_blank', 'true_false']);
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $table->enum('source', ['exercise', 'past_paper', 'additional'])->default('exercise');
            $table->text('question_text');
            $table->json('options')->nullable();
            $table->text('correct_answer')->nullable();
            $table->decimal('default_marks', 5, 2)->default(1.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_questions');
        Schema::dropIfExists('paper_chapters');
    }
};
