<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak alokasi NBDTS. Baris `allocated` tidak pernah dihapus dan tidak
 * pernah diubah statusnya — nomor yang sudah commit tidak pernah dipakai
 * ulang (D-003).
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.8
 */
class NbdtsAllocation extends Model
{
    protected $table = 'nbdts_allocations';

    public const STATUS_RESERVED = 'reserved';
    public const STATUS_ALLOCATED = 'allocated';
    public const STATUS_RELEASED = 'released';

    protected $fillable = [
        'nbdts',
        'account_id',
        'status',
        'allocated_at',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'allocated_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
