<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan metadata backup database + file privat (bukan isi backup).
 * File backup disimpan di storage privat di luar web root.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §7.4
 */
class Backup extends Model
{
    protected $table = 'backups';

    public const SCOPE_DATABASE = 'database';
    public const SCOPE_FILES = 'files';
    public const SCOPE_FULL = 'full';

    public const SCOPES = [
        self::SCOPE_DATABASE,
        self::SCOPE_FILES,
        self::SCOPE_FULL,
    ];

    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_VERIFIED = 'verified';

    public const STATUSES = [
        self::STATUS_RUNNING,
        self::STATUS_COMPLETED,
        self::STATUS_FAILED,
        self::STATUS_VERIFIED,
    ];

    protected $fillable = [
        'created_by',
        'scope',
        'version',
        'storage_path',
        'size_bytes',
        'status',
        'failure_reason',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function isUsable(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_VERIFIED], true)
            && $this->storage_path !== null;
    }
}
