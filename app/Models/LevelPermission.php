<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permission dasar per klasifikasi (allow/deny).
 * Semua Kader dan Pendekar wajib mendapat akses modul pengelolaan cabang
 * (D-009) — ditegakkan di LevelPermissionSeeder.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.6
 */
class LevelPermission extends Model
{
    protected $table = 'level_permissions';

    protected $fillable = [
        'level_id',
        'permission_id',
        'is_allowed',
    ];

    protected function casts(): array
    {
        return [
            'is_allowed' => 'boolean',
        ];
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(MemberLevel::class, 'level_id');
    }

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class, 'permission_id');
    }
}
