<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Absensi latihan per anggota per sesi (DATABASE-DICTIONARY.md §2.4). */
class AttendanceRecord extends Model
{
    protected $table = 'attendance_records';

    public const STATUS_PRESENT = 'present';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_EXCUSED = 'excused';
    public const STATUS_LATE = 'late';

    public const STATUSES = [
        self::STATUS_PRESENT,
        self::STATUS_ABSENT,
        self::STATUS_EXCUSED,
        self::STATUS_LATE,
    ];

    protected $fillable = [
        'training_session_id',
        'member_id',
        'attendance_status',
        'recorded_by',
        'recorded_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'recorded_by');
    }
}
