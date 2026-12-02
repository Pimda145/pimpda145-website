<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembayaran manual UKT (MIGRATION-PLAN 4.3).
 * Status: pending_verification, verified, rejected.
 * Unggah bukti TIDAK sama dengan verifikasi.
 * `method`: bank_transfer | e_wallet | other — data rekening/e-wallet
 * resmi dikelola Admin lewat pengaturan, bukan di-hard-code (U-009).
 */
class Payment extends Model
{
    protected $table = 'payments';

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING_VERIFICATION,
        self::STATUS_VERIFIED,
        self::STATUS_REJECTED,
    ];

    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_E_WALLET = 'e_wallet';
    public const METHOD_OTHER = 'other';

    public const METHODS = [
        self::METHOD_BANK_TRANSFER,
        self::METHOD_E_WALLET,
        self::METHOD_OTHER,
    ];

    protected $fillable = [
        'ukt_registration_id',
        'amount',
        'method',
        'payer_name',
        'paid_at',
        'transfer_reference',
        'proof_file_asset_id',
        'payment_status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'verified_transaction_reference',
        'idempotency_key',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(UktRegistration::class, 'ukt_registration_id');
    }

    public function proofFile(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'proof_file_asset_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'reviewed_by');
    }

    public function isDecided(): bool
    {
        return in_array($this->payment_status, [self::STATUS_VERIFIED, self::STATUS_REJECTED], true);
    }
}
