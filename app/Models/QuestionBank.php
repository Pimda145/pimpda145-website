<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bank soal UKT (MIGRATION-PLAN 4.4).
 * `category`: Keislaman | Ketapaksucian.
 */
class QuestionBank extends Model
{
    protected $table = 'question_banks';

    public const CATEGORY_KEISLAMAN = 'Keislaman';
    public const CATEGORY_KETAPAKSUCIAN = 'Ketapaksucian';

    public const CATEGORIES = [
        self::CATEGORY_KEISLAMAN,
        self::CATEGORY_KETAPAKSUCIAN,
    ];

    protected $fillable = [
        'name',
        'category',
        'description',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'question_bank_id');
    }
}
