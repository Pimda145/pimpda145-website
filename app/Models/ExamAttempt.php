<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Attempt ujian teori (MIGRATION-PLAN 4.8).
 * `status`: in_progress, submitted, graded, expired.
 * `question_snapshot` menyimpan soal + versi + urutan + kunci jawaban;
 * kunci HANYA dipakai server untuk auto-grade.
 */
class ExamAttempt extends Model
{
    protected $table = 'exam_attempts';

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_GRADED = 'graded';
    public const STATUS_EXPIRED = 'expired';

    public const STATUSES = [
        self::STATUS_IN_PROGRESS,
        self::STATUS_SUBMITTED,
        self::STATUS_GRADED,
        self::STATUS_EXPIRED,
    ];

    protected $fillable = [
        'exam_session_id',
        'ukt_registration_id',
        'account_id',
        'started_at',
        'ends_at',
        'submitted_at',
        'status',
        'question_snapshot',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'submitted_at' => 'datetime',
            'question_snapshot' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(UktRegistration::class, 'ukt_registration_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'exam_attempt_id');
    }

    public function score(): HasOne
    {
        return $this->hasOne(ExamScore::class, 'exam_attempt_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isExpired(): bool
    {
        return $this->ends_at !== null && now()->gt($this->ends_at);
    }
}
