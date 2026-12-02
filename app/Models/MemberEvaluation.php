<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Evaluasi/perkembangan anggota (DATABASE-DICTIONARY.md §2.5).
 * Visibilitas: private = hanya penilai + Admin; branch = pengelola cabang
 * terkait + anggota yang dievaluasi + Admin; admin = Admin saja.
 */
class MemberEvaluation extends Model
{
    use SoftDeletes;

    protected $table = 'member_evaluations';

    public const VISIBILITY_PRIVATE = 'private';
    public const VISIBILITY_BRANCH = 'branch';
    public const VISIBILITY_ADMIN = 'admin';

    public const VISIBILITIES = [
        self::VISIBILITY_PRIVATE,
        self::VISIBILITY_BRANCH,
        self::VISIBILITY_ADMIN,
    ];

    protected $fillable = [
        'member_id',
        'branch_id',
        'evaluator_id',
        'evaluation_date',
        'observation',
        'follow_up',
        'visibility',
    ];

    protected function casts(): array
    {
        return [
            'evaluation_date' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'evaluator_id');
    }
}
