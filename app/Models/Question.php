<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Soal UKT (MIGRATION-PLAN 4.5).
 * `question_type`: single_choice | essay. Perubahan isi soal membuat
 * versi baru (versi lama tetap tersimpan untuk snapshot attempt).
 */
class Question extends Model
{
    use SoftDeletes;

    protected $table = 'questions';

    public const TYPE_SINGLE_CHOICE = 'single_choice';
    public const TYPE_ESSAY = 'essay';

    public const TYPES = [
        self::TYPE_SINGLE_CHOICE,
        self::TYPE_ESSAY,
    ];

    protected $fillable = [
        'question_bank_id',
        'category',
        'question_type',
        'question_text',
        'version',
        'points',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class, 'question_id')->orderBy('sort_order');
    }
}
