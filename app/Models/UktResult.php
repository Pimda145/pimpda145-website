<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Hasil UKT (MIGRATION-PLAN 4.11).
 * Nilai teori & praktik TERPISAH; `final_score` hanya bila bobot
 * event tersedia (U-006). `result_status`: draft, in_review,
 * ready_for_approval, approved, rejected, published.
 * `review_status`: pending, ready_for_approval, returned_for_correction.
 * `approval_status`: pending, approved, rejected.
 */
class UktResult extends Model
{
    protected $table = 'ukt_results';

    public const RESULT_DRAFT = 'draft';
    public const RESULT_IN_REVIEW = 'in_review';
    public const RESULT_READY_FOR_APPROVAL = 'ready_for_approval';
    public const RESULT_APPROVED = 'approved';
    public const RESULT_REJECTED = 'rejected';
    public const RESULT_PUBLISHED = 'published';

    public const RESULT_STATUSES = [
        self::RESULT_DRAFT,
        self::RESULT_IN_REVIEW,
        self::RESULT_READY_FOR_APPROVAL,
        self::RESULT_APPROVED,
        self::RESULT_REJECTED,
        self::RESULT_PUBLISHED,
    ];

    public const REVIEW_PENDING = 'pending';
    public const REVIEW_READY = 'ready_for_approval';
    public const REVIEW_RETURNED = 'returned_for_correction';

    public const APPROVAL_PENDING = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';

    protected $fillable = [
        'ukt_registration_id',
        'exam_attempt_id',
        'member_id',
        'target_level_id',
        'theory_score',
        'practical_score',
        'final_score',
        'result_status',
        'review_status',
        'approval_status',
        'reviewer_account_id',
        'approver_account_id',
        'reviewed_at',
        'approved_at',
        'review_note',
        'approval_note',
        'correction_history',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'theory_score' => 'decimal:2',
            'practical_score' => 'decimal:2',
            'final_score' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'correction_history' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(UktRegistration::class, 'ukt_registration_id');
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function targetLevel(): BelongsTo
    {
        return $this->belongsTo(MemberLevel::class, 'target_level_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'reviewer_account_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'approver_account_id');
    }

    public function score(): HasOne
    {
        return $this->hasOne(ExamScore::class, 'ukt_result_id');
    }

    public function isPublished(): bool
    {
        return $this->result_status === self::RESULT_PUBLISHED;
    }

    public function isApproved(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED;
    }
}
