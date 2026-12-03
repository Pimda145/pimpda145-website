<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penyimpanan kunci idempotency + hasil operasi (API-CONTRACTS §4.2).
 * `response_body` tidak boleh berisi secret atau data pribadi lengkap.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §7.5
 */
class IdempotencyKey extends Model
{
    protected $table = 'idempotency_keys';

    protected $fillable = [
        'idempotency_key',
        'account_id',
        'operation',
        'response_body',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
