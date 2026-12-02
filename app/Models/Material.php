<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Materi pembelajaran (DATABASE-DICTIONARY.md §3.2).
 * Status: draft, scheduled, published, expired, archived.
 * Hanya `published` yang dalam masa berlaku tampil sesuai audience.
 * `target_levels`: JSON array kode klasifikasi; kosong = semua anggota.
 */
class Material extends Model
{
    use SoftDeletes;

    protected $table = 'materials';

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
        'author_account_id',
        'updated_by',
        'title',
        'slug',
        'body',
        'target_levels',
        'is_required',
        'status',
        'published_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'target_levels' => 'array',
            'is_required' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MaterialCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'author_account_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaterialAttachment::class, 'material_id')->orderBy('sort_order');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(MaterialProgress::class, 'material_id');
    }

    /** Materi sedang terbit (status + jadwal + masa berlaku). */
    public function isPublishedNow(): bool
    {
        if ($this->status !== self::STATUS_PUBLISHED) {
            return false;
        }

        if ($this->published_at !== null && $this->published_at->isFuture()) {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    /**
     * Apakah materi boleh dibaca akun ini (audience)?
     * Admin/pengelola konten selalu boleh; anggota mengikuti target_levels.
     */
    public function visibleToAudience(?Account $account): bool
    {
        $targets = $this->target_levels ?? [];

        if ($targets === []) {
            return true;
        }

        if ($account === null) {
            return false;
        }

        $levelCode = $account->member()->first()?->level?->code;

        return $levelCode !== null && in_array($levelCode, $targets, true);
    }
}
