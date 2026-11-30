<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // MySQL cannot roll back table creation, so a failed run leaves tables behind: skip ones that exist.
        if (! Schema::hasTable('paper_chapters')) {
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
        }

        if (! Schema::hasTable('paper_questions')) {
        Schema::create('paper_questions', function (Blueprint $table) {
            $table->id();
            $table->string('class_name');
            $table->string('subject');
            $table->foreignId('paper_chapter_id')->nullable()->constrained('paper_chapters')->nullOnDelete();
            // teachers.id is a string(32) key, so this is a plain nullable column (no foreign key).
            $table->string('teacher_id', 32)->nullable()->index();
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
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_questions');
        Schema::dropIfExists('paper_chapters');
    }
};
