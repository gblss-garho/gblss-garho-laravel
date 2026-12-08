<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dictionary_words')) {
            Schema::create('dictionary_words', function (Blueprint $table) {
                $table->id();
                $table->string('en', 120)->unique();
                $table->string('ur', 200)->default('');
                $table->string('sd', 200)->default('');
                $table->string('cat', 60)->default('General')->index();
                $table->timestamps();
            });
        }

        // start with the Kids Corner words, then the extra school-level words (existing words are never overwritten)
        $files = [public_path('js/kids-data.json'), database_path('data/dictionary_extra.json')];
        $now = now();
        foreach ($files as $f) {
            if (! is_file($f)) {
                continue;
            }
            $json = json_decode((string) file_get_contents($f), true);
            $words = isset($json['dict']) ? $json['dict'] : $json;
            foreach (array_chunk((array) $words, 100) as $chunk) {
                DB::table('dictionary_words')->insertOrIgnore(array_map(fn ($w) => [
                    'en' => $w['en'], 'ur' => $w['ur'], 'sd' => $w['sd'], 'cat' => $w['cat'] ?? 'General',
                    'created_at' => $now, 'updated_at' => $now,
                ], $chunk));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dictionary_words');
    }
};
