<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DictionaryWord extends Model
{
    protected $fillable = ['en', 'ur', 'sd', 'cat'];

    /** English, Urdu or Sindhi text matches; words that start with the search come first. */
    public function scopeSearch($query, ?string $q, ?string $cat = null, ?string $letter = null)
    {
        if ($letter !== null && preg_match('/^[A-Za-z]$/', $letter)) {
            $query->where('en', 'like', $letter.'%');
        }
        $q = trim((string) $q);
        if ($cat !== null && $cat !== '' && $cat !== 'All') {
            $query->where('cat', $cat);
        }
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query->where(fn ($w) => $w->where('en', 'like', $like)->orWhere('ur', 'like', $like)->orWhere('sd', 'like', $like))
                ->orderByRaw('CASE WHEN en LIKE ? THEN 0 ELSE 1 END', [str_replace(['%', '_'], ['\\%', '\\_'], $q).'%']);
        }

        return $query->orderBy('en');
    }
}
