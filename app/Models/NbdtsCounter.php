<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Counter satu baris untuk allocator NBDTS (id selalu 1).
 * Dibaca dengan `SELECT ... FOR UPDATE` selama alokasi (ERD.md §5).
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.9
 */
class NbdtsCounter extends Model
{
    protected $table = 'nbdts_counters';

    public $timestamps = false;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'id',
        'next_number',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }
}
