<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Item media dalam album (DATABASE-DICTIONARY.md §3.10). */
class GalleryItem extends Model
{
    protected $table = 'gallery_items';

    protected $fillable = [
        'album_id',
        'file_asset_id',
        'title',
        'alt_text',
        'sort_order',
    ];

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'album_id');
    }

    public function fileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'file_asset_id');
    }
}
