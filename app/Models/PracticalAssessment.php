<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nilai praktik langsung (MIGRATION-PLAN 4.10).
 * Terpisah dari nilai teori. `scores` JSON per kategori rubrik
 * (struktur rubrik menunggu U-008). `status`: recorded, under_review,
 * confirmed.
 */
class PracticalAssessment extends Model
{
    protected $table = 'practical_assessments';

    public const STATUS_RECORDED = 'recorded';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUSES = [
        self::STATUS_RECORDED,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_CONFIRMED,
    ];

    protected $fillable = [
        'ukt_registration_id',
        'ukt_event_id',
        'examiner_account_id',
        'rubric_version',
        'assessment_date',
        'scores',
        'score',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
            'scores' => 'array',
            'score' => 'decimal:2',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(UktRegistration::class, 'ukt_registration_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(UktEvent::class, 'ukt_event_id');
    }

    public function examiner(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'examiner_account_id');
    }
}
