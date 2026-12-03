<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan ekspor laporan (R7/R8). Hanya metadata — file CSV disimpan
 * di storage privat dengan tautan unduh bertanda tangan yang
 * kedaluwarsa. Ekspor sensitif diaudit (`export.sensitive`).
 */
class ReportExport extends Model
{
    protected $table = 'report_exports';

    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    public const TYPES = [
        'members',
        'branches',
        'achievements',
        'certificates',
        'ukt',
        'payments',
    ];

    protected $fillable = [
        'requested_by',
        'type',
        'format',
        'filters',
        'status',
        'storage_path',
        'size_bytes',
        'row_count',
        'failure_reason',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'requested_by');
    }

    public function isDownloadable(): bool
    {
        return $this->status === self::STATUS_COMPLETED
            && $this->storage_path !== null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
