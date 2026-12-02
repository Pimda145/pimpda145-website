<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kehadiran peserta kegiatan (DATABASE-DICTIONARY.md §3.8). */
class ActivityAttendance extends Model
{
    protected $table = 'activity_attendance';

    public const STATUSES = [
        AttendanceRecord::STATUS_PRESENT,
        AttendanceRecord::STATUS_ABSENT,
        AttendanceRecord::STATUS_EXCUSED,
        AttendanceRecord::STATUS_LATE,
    ];

    protected $fillable = [
        'activity_id',
        'member_id',
        'attendance_status',
        'recorded_by',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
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

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'recorded_by');
    }
}
