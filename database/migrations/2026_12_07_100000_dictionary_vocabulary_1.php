<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** English vocabulary with Urdu meanings (Sindhi is added later by the admin); words that already exist are left alone, so this is safe to run twice. */
    public function up(): void
    {
        $f = database_path('data/dictionary_vocab_1.json');
        if (! is_file($f) || ! \Illuminate\Support\Facades\Schema::hasTable('dictionary_words')) {
            return;
        }
        $now = now();
        foreach (array_chunk((array) json_decode((string) file_get_contents($f), true), 100) as $chunk) {
            DB::table('dictionary_words')->insertOrIgnore(array_map(fn ($w) => [
                'en' => $w['en'], 'ur' => $w['ur'], 'sd' => $w['sd'], 'cat' => $w['cat'] ?? 'General',
                'created_at' => $now, 'updated_at' => $now,
            ], $chunk));
        }
    }

    public function down(): void
    {
    }
};
