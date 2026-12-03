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
        'scanned_file_asset_id',
        'rotation_degrees',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'rotation_degrees' => 'integer',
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

    /** Versi scan (berwarna) dari foto bukti; null untuk non-foto. */
    public function scannedFileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'scanned_file_asset_id');
    }

    /**
     * Aset yang DITAMPILKAN sebagai bukti (klarifikasi pemilik 2026-12-03):
     * versi scan bila ada, file asli hanya bila tidak ada versi scan
     * (dokumen non-foto seperti PDF). File asli foto tidak pernah
     * ditampilkan di UI normal.
     */
    public function displayFileAsset(): ?FileAsset
    {
        return $this->scannedFileAsset ?? $this->fileAsset;
    }

    public function hasScan(): bool
    {
        return $this->scanned_file_asset_id !== null;
    }
}
