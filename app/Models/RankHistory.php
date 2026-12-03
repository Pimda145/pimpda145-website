<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat perubahan tingkatan. Append-only: setiap perubahan sah menambah
 * baris; histori lama tidak ditimpa. Perubahan tingkatan lewat UKT
 * terjadi otomatis saat ujian selesai (D-021).
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.4
 */
class RankHistory extends Model
{
    protected $table = 'rank_histories';

    protected $fillable = [
        'member_id',
        'from_level_id',
        'to_level_id',
        'ukt_event_id',
        'approval_reference',
        'effective_at',
        'approved_by_account_id',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function fromLevel(): BelongsTo
    {
        return $this->belongsTo(MemberLevel::class, 'from_level_id');
    }

    public function toLevel(): BelongsTo
    {
        return $this->belongsTo(MemberLevel::class, 'to_level_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'approved_by_account_id');
    }
}
