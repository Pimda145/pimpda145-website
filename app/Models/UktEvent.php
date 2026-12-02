<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Event UKT Pimda/Cabang (DATABASE-DICTIONARY.md §4, MIGRATION-PLAN 4.1).
 * Status: draft, published, registration_closed, in_progress, review,
 * completed, archived. Biaya/kuota/bobot/ambang adalah konfigurasi
 * per event — TIDAK ada nilai hard-code (U-006, U-009, U-010).
 */
class UktEvent extends Model
{
    use SoftDeletes;

    protected $table = 'ukt_events';

    public const TYPE_PIMDA = 'Pimda';
    public const TYPE_CABANG = 'Cabang';

    public const TYPES = [self::TYPE_PIMDA, self::TYPE_CABANG];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_REGISTRATION_CLOSED = 'registration_closed';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_REVIEW = 'review';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_REGISTRATION_CLOSED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_REVIEW,
        self::STATUS_COMPLETED,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'event_code',
        'event_type',
        'title',
        'branch_id',
        'organizer_ref',
        'description',
        'location',
        'starts_at',
        'ends_at',
        'registration_open_at',
        'registration_close_at',
        'fee',
        'quota',
        'requirements',
        'eligibility_config',
        'scoring_config',
        'event_status',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_open_at' => 'datetime',
            'registration_close_at' => 'datetime',
            'fee' => 'decimal:2',
            'eligibility_config' => 'array',
            'scoring_config' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function configuration(): HasOne
    {
        return $this->hasOne(UktConfiguration::class, 'ukt_event_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(UktEventAssignment::class, 'ukt_event_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(UktRegistration::class, 'ukt_event_id');
    }

    public function examSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class, 'ukt_event_id');
    }

    public function isPublished(): bool
    {
        return $this->event_status === self::STATUS_PUBLISHED;
    }

    public function registrationOpen(): bool
    {
        if (! $this->isPublished()) {
            return false;
        }

        $now = now();

        if ($this->registration_open_at !== null && $now->lt($this->registration_open_at)) {
            return false;
        }

        if ($this->registration_close_at !== null && $now->gt($this->registration_close_at)) {
            return false;
        }

        return true;
    }
}
