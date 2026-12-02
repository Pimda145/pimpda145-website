<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Afiliasi anggota ke cabang — histori dipertahankan.
 * Pindah cabang menutup baris lama (end_date + status ended) dan membuka
 * baris baru; tidak ada hard delete. `role` membedakan anggota biasa
 * dengan pelatih (identitas anggota yang sama, tanpa profil duplikat).
 */
class BranchMembership extends Model
{
    protected $table = 'branch_memberships';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_ENDED = 'ended';

    public const ROLE_MEMBER = 'member';
    public const ROLE_COACH = 'coach';
    public const ROLE_ASSISTANT_COACH = 'assistant_coach';

    public const ROLES = [
        self::ROLE_MEMBER,
        self::ROLE_COACH,
        self::ROLE_ASSISTANT_COACH,
    ];

    protected $fillable = [
        'branch_id',
        'member_id',
        'start_date',
        'end_date',
        'status',
        'role',
        'is_primary',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_primary' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'recorded_by');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->end_date === null;
    }

    public function isCoach(): bool
    {
        return in_array($this->role, [self::ROLE_COACH, self::ROLE_ASSISTANT_COACH], true);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)->whereNull('end_date');
    }
}
