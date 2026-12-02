<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penugasan peran fungsional UKT per event (MIGRATION-PLAN 4.1c).
 * Role: examiner | reviewer | approver. Tanpa nama/jabatan karangan
 * (U-011). Pemisahan tugas (N-003) ditegakkan di UktService.
 */
class UktEventAssignment extends Model
{
    protected $table = 'ukt_event_assignments';

    public const ROLE_EXAMINER = 'examiner';
    public const ROLE_REVIEWER = 'reviewer';
    public const ROLE_APPROVER = 'approver';

    public const ROLES = [
        self::ROLE_EXAMINER,
        self::ROLE_REVIEWER,
        self::ROLE_APPROVER,
    ];

    protected $fillable = [
        'ukt_event_id',
        'account_id',
        'role',
        'assigned_by',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(UktEvent::class, 'ukt_event_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'assigned_by');
    }
}
