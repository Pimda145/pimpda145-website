<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pendaftaran UKT (MIGRATION-PLAN 4.2).
 * Status: pending_payment, confirmed, cancelled, completed.
 * `eligibility_snapshot`/`fee_snapshot` menjaga histori.
 */
class UktRegistration extends Model
{
    use SoftDeletes;

    protected $table = 'ukt_registrations';

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_CONFIRMED,
        self::STATUS_CANCELLED,
        self::STATUS_COMPLETED,
    ];

    /** Status yang dihitung sebagai pendaftaran aktif (cegah ganda). */
    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
    ];

    protected $fillable = [
        'ukt_event_id',
        'member_id',
        'registration_status',
        'eligibility_snapshot',
        'fee_snapshot',
        'participant_number',
        'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'eligibility_snapshot' => 'array',
            'fee_snapshot' => 'decimal:2',
            'registered_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(UktEvent::class, 'ukt_event_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'ukt_registration_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(UktResult::class, 'ukt_registration_id');
    }

    public function practicalAssessment(): HasOne
    {
        return $this->hasOne(PracticalAssessment::class, 'ukt_registration_id');
    }

    public function isActive(): bool
    {
        return in_array($this->registration_status, self::ACTIVE_STATUSES, true);
    }

    public function verifiedPayment(): ?Payment
    {
        return $this->payments()
            ->where('payment_status', Payment::STATUS_VERIFIED)
            ->latest('id')
            ->first();
    }
}
