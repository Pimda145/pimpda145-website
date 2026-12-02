<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * File bukti prestasi (DATABASE-DICTIONARY.md §4.2).
 * File fisik dicatat di `file_assets` (storage privat).
 */
class AchievementFile extends Model
{
    protected $table = 'achievement_files';

    protected $fillable = [
        'achievement_id',
        'file_asset_id',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function achievement(): BelongsTo
    {
        return $this->belongsTo(Achievement::class, 'achievement_id');
    }

    public function fileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'file_asset_id');
    }
}
