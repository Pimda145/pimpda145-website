<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log audit tindakan sensitif. Append-only: log tidak diubah/dihapus oleh
 * pengguna. Jangan mencatat password, token, data pribadi lengkap, atau
 * bukti transaksi di log.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §6.2
 */
class AuditLog extends Model
{
    protected $table = 'audit_logs';

    /** Log audit hanya punya `created_at` — tidak ada `updated_at`. */
    public $timestamps = false;

    protected $fillable = [
        'actor_account_id',
        'action',
        'entity_type',
        'entity_id',
        'before_summary',
        'after_summary',
        'reason',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'before_summary' => 'array',
            'after_summary' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'actor_account_id');
    }
}
