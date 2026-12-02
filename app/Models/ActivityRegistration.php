<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pendaftaran anggota pada kegiatan (DATABASE-DICTIONARY.md §3.7). */
class ActivityRegistration extends Model
{
    protected $table = 'activity_registrations';

    public const STATUS_REGISTERED = 'registered';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_ATTENDED = 'attended';

    public const STATUSES = [
        self::STATUS_REGISTERED,
        self::STATUS_CANCELLED,
        self::STATUS_ATTENDED,
    ];

    protected $fillable = [
        'activity_id',
        'member_id',
        'status',
        'registered_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }
}
