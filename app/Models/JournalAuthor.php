<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penulis tambahan jurnal (DATABASE-DICTIONARY.md §4.5).
 * Penulis utama tetap di `journals.author_account_id`.
 */
class JournalAuthor extends Model
{
    protected $table = 'journal_authors';

    protected $fillable = [
        'journal_id',
        'account_id',
        'author_order',
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
