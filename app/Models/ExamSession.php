<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sesi ujian teori (MIGRATION-PLAN 4.7).
 * `status`: draft, scheduled, open, closed.
 */
class ExamSession extends Model
{
    protected $table = 'exam_sessions';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SCHEDULED,
        self::STATUS_OPEN,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'ukt_event_id',
        'question_bank_id',
        'title',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'max_attempts',
        'shuffle_questions',
        'shuffle_options',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(UktEvent::class, 'ukt_event_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'exam_session_id');
    }

    /** Sesi sedang dalam jendela waktu (bukan status administratif). */
    public function withinWindow(): bool
    {
        $now = now();

        return $now->gte($this->starts_at) && $now->lte($this->ends_at);
    }
}
