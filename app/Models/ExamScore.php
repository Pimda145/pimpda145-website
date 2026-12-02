<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Skor teori per attempt (MIGRATION-PLAN 4.12).
 * Terpisah dari nilai praktik. `status`: pending_essay, graded.
 */
class ExamScore extends Model
{
    protected $table = 'exam_scores';

    public const STATUS_PENDING_ESSAY = 'pending_essay';
    public const STATUS_GRADED = 'graded';

    public const STATUSES = [
        self::STATUS_PENDING_ESSAY,
        self::STATUS_GRADED,
    ];

    protected $fillable = [
        'exam_attempt_id',
        'ukt_result_id',
        'objective_score',
        'essay_score',
        'total_score',
        'status',
        'scored_by',
    ];

    protected function casts(): array
    {
        return [
            'objective_score' => 'decimal:2',
            'essay_score' => 'decimal:2',
            'total_score' => 'decimal:2',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(UktResult::class, 'ukt_result_id');
    }

    public function scorer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'scored_by');
    }
}
