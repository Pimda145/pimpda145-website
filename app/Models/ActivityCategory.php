<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Kategori kegiatan (DATABASE-DICTIONARY.md §3.5). */
class ActivityCategory extends Model
{
    protected $table = 'activity_categories';

    protected $fillable = ['name', 'slug'];

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'category_id');
    }

    public static function slugFor(string $name): string
    {
        return Str::slug($name, '-', 'id');
    }
}
