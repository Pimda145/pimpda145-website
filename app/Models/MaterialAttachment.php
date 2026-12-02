<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lampiran materi (DATABASE-DICTIONARY.md §3.3). */
class MaterialAttachment extends Model
{
    protected $table = 'material_attachments';

    protected $fillable = [
        'material_id',
        'file_asset_id',
        'label',
        'sort_order',
    ];

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function fileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'file_asset_id');
    }
}
