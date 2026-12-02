<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Kegiatan (DATABASE-DICTIONARY.md §3.6).
 * Status: draft, scheduled, published, expired, archived.
 * Pendaftaran online hanya bila `registration_enabled` dan dalam periode.
 */
class Activity extends Model
{
    use SoftDeletes;

    protected $table = 'activities';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SCHEDULED,
        self::STATUS_PUBLISHED,
        self::STATUS_EXPIRED,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'category_id',
        'created_by',
        'title',
        'slug',
        'description',
        'organizer',
        'starts_at',
        'ends_at',
        'location',
        'target_audience',
        'requirements',
        'contact_info',
        'registration_enabled',
        'quota',
        'registration_open_at',
        'registration_close_at',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_enabled' => 'boolean',
            'registration_open_at' => 'datetime',
            'registration_close_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ActivityCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ActivityRegistration::class, 'activity_id');
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(ActivityAttendance::class, 'activity_id');
    }

    public function galleryAlbums(): HasMany
    {
        return $this->hasMany(GalleryAlbum::class, 'activity_id');
    }

    public function isPublishedNow(): bool
    {
        if ($this->status !== self::STATUS_PUBLISHED) {
            return false;
        }

        return $this->published_at === null || $this->published_at->isPast();
    }

    public function registrationOpenNow(): bool
    {
        if (! $this->registration_enabled || ! $this->isPublishedNow()) {
            return false;
        }

        $now = now();

        if ($this->registration_open_at !== null && $this->registration_open_at->isFuture()) {
            return false;
        }

        return $this->registration_close_at === null || $this->registration_close_at->isFuture();
    }

    public function registeredCount(): int
    {
        return $this->registrations()->where('status', ActivityRegistration::STATUS_REGISTERED)->count();
    }

    public function quotaReached(): bool
    {
        return $this->quota !== null && $this->registeredCount() >= $this->quota;
    }
}
