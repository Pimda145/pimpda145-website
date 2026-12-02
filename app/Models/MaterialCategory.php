<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Kategori materi (DATABASE-DICTIONARY.md §3.1). */
class MaterialCategory extends Model
{
    protected $table = 'material_categories';

    protected $fillable = ['name', 'slug', 'description'];

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'category_id');
    }

    public static function slugFor(string $name): string
    {
        return Str::slug($name, '-', 'id');
    }
}
