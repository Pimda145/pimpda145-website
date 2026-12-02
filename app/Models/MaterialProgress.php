<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penanda materi dibuka/dipelajari (DATABASE-DICTIONARY.md §3.4). */
class MaterialProgress extends Model
{
    protected $table = 'material_progress';

    protected $fillable = [
        'material_id',
        'account_id',
        'opened_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'material_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
