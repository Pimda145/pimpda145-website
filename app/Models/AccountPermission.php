<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengecualian permission per akun (grant/revoke) dengan alasan, pemberi
 * izin, dan masa berlaku. Alasan wajib diisi di aplikasi; grant/revoke
 * diaudit.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.7
 */
class AccountPermission extends Model
{
    protected $table = 'account_permissions';

    protected $fillable = [
        'account_id',
        'permission_id',
        'is_granted',
        'reason',
        'granted_by_account_id',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_granted' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'permission_id');
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'granted_by_account_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
