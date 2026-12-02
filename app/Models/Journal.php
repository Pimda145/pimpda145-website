<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Jurnal/penelitian Kader/Pendekar (DATABASE-DICTIONARY.md §4.4).
 * Status: draft, submitted, approved, needs_revision, archived.
 * Dokumen disimpan sebagai satu `file_asset_id` (privat).
 */
class Journal extends Model
{
    use SoftDeletes;

    protected $table = 'journals';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_NEEDS_REVISION = 'needs_revision';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SUBMITTED,
        self::STATUS_APPROVED,
        self::STATUS_NEEDS_REVISION,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'author_account_id',
        'title',
        'category',
        'abstract',
        'body',
        'references_text',
        'file_asset_id',
        'publication_date',
        'review_status',
        'reviewer_account_id',
        'review_note',
    ];

    protected function casts(): array
    {
        return [
            'publication_date' => 'date',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'author_account_id');
    }

    public function fileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'file_asset_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'reviewer_account_id');
    }

    /** Penulis tambahan (di luar penulis utama). */
    public function authors(): HasMany
    {
        return $this->hasMany(JournalAuthor::class, 'journal_id')->orderBy('author_order');
    }

    public function isEditableByAuthor(): bool
    {
        return in_array($this->review_status, [
            self::STATUS_DRAFT,
            self::STATUS_NEEDS_REVISION,
        ], true);
    }

    /** Apakah akun ini penulis (utama atau tambahan) jurnal ini? */
    public function isAuthor(Account $account): bool
    {
        if ((int) $this->author_account_id === (int) $account->id) {
            return true;
        }

        return $this->authors()->where('account_id', $account->id)->exists();
    }
}
