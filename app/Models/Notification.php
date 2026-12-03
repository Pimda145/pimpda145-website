<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi in-app. Kanal eksternal (email/WhatsApp/SMS) menunggu
 * U-013 — rilis awal in-app saja.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §6.1
 */
class Notification extends Model
{
    protected $table = 'notifications';

    public const TYPE_MATERIAL_NEW = 'material_new';
    public const TYPE_ACTIVITY_NEW = 'activity_new';
    public const TYPE_ANNOUNCEMENT = 'announcement';
    public const TYPE_UKT_SCHEDULE = 'ukt_schedule';
    public const TYPE_PAYMENT_STATUS = 'payment_status';
    public const TYPE_EXAM_SCHEDULE = 'exam_schedule';
    public const TYPE_UKT_RESULT = 'ukt_result';
    public const TYPE_VERIFICATION = 'verification';

    public const TYPES = [
        self::TYPE_MATERIAL_NEW,
        self::TYPE_ACTIVITY_NEW,
        self::TYPE_ANNOUNCEMENT,
        self::TYPE_UKT_SCHEDULE,
        self::TYPE_PAYMENT_STATUS,
        self::TYPE_EXAM_SCHEDULE,
        self::TYPE_UKT_RESULT,
        self::TYPE_VERIFICATION,
    ];

    protected $fillable = [
        'recipient_account_id',
        'type',
        'title',
        'body',
        'related_type',
        'related_id',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'recipient_account_id');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
