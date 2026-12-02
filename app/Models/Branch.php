<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Cabang latihan (DATABASE-DICTIONARY.md §2.1). */
class Branch extends Model
{
    use SoftDeletes;

    protected $table = 'branches';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'branch_code',
        'name',
        'address',
        'latitude',
        'longitude',
        'contact',
        'schedule_text',
        'status',
        'public_visibility',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'public_visibility' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(BranchMembership::class, 'branch_id');
    }

    /** Afiliasi yang masih aktif (end_date kosong, status active). */
    public function activeMemberships(): HasMany
    {
        return $this->memberships()->where('status', BranchMembership::STATUS_ACTIVE);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'branch_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(MemberEvaluation::class, 'branch_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function scopeVisiblePublic($query)
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('public_visibility', true);
    }
}
