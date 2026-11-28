<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();
            $t->string('kind', 12)->default('complaint'); // complaint | suggestion
            $t->string('category', 40);
            $t->string('name', 80)->nullable();
            $t->string('phone', 30)->nullable();
            $t->text('message');
            $t->string('status', 12)->default('new')->index(); // new | review | resolved
            $t->text('reply')->nullable();         // shown to the person who sent it
            $t->text('internal_note')->nullable(); // admin only
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
