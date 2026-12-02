<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Prestasi anggota (DATABASE-DICTIONARY.md §4.1).
 * Status: draft, pending_review, approved, needs_revision, rejected,
 * archived. `participation_type`: prestasi | pemasalan (D-018).
 */
class Achievement extends Model
{
    use SoftDeletes;

    protected $table = 'achievements';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_NEEDS_REVISION = 'needs_revision';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING_REVIEW,
        self::STATUS_APPROVED,
        self::STATUS_NEEDS_REVISION,
        self::STATUS_REJECTED,
        self::STATUS_ARCHIVED,
    ];

    public const PARTICIPATION_PRESTASI = 'prestasi';
    public const PARTICIPATION_PEMASALAN = 'pemasalan';

    public const PARTICIPATION_TYPES = [
        self::PARTICIPATION_PRESTASI,
        self::PARTICIPATION_PEMASALAN,
    ];

    /** Label tampilan jenis partisipasi. */
    public const PARTICIPATION_LABELS = [
        self::PARTICIPATION_PRESTASI => 'Prestasi',
        self::PARTICIPATION_PEMASALAN => 'Pemasalan',
    ];

    protected $fillable = [
        'member_id',
        'event_name',
        'organizer',
        'event_date',
        'event_level',
        'participation_type',
        'sport',
        'category',
        'class_name',
        'age_group',
        'result',
        'description',
        'review_status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'reviewed_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(AchievementFile::class, 'achievement_id');
    }

    public function isEditableByOwner(): bool
    {
        return in_array($this->review_status, [
            self::STATUS_DRAFT,
            self::STATUS_NEEDS_REVISION,
        ], true);
    }
}
