<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Sertifikat anggota (DATABASE-DICTIONARY.md §4.3, D-019).
 * Status: draft, pending_verification, verified, needs_revision,
 * rejected, revoked. `certificate_number` hanya diisi bila ada dari
 * penerbit (format menunggu U-017). `verification_token` tidak pernah
 * diisi pada Tahap 07 — verifikasi publik/QR belum disetujui.
 */
class Certificate extends Model
{
    use SoftDeletes;

    protected $table = 'certificates';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_NEEDS_REVISION = 'needs_revision';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REVOKED = 'revoked';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING_VERIFICATION,
        self::STATUS_VERIFIED,
        self::STATUS_NEEDS_REVISION,
        self::STATUS_REJECTED,
        self::STATUS_REVOKED,
    ];

    public const TYPE_UKT = 'ukt';
    public const TYPE_KEGIATAN = 'kegiatan';
    public const TYPE_PELATIHAN = 'pelatihan';
    public const TYPE_LAINNYA = 'lainnya';

    public const TYPES = [
        self::TYPE_UKT,
        self::TYPE_KEGIATAN,
        self::TYPE_PELATIHAN,
        self::TYPE_LAINNYA,
    ];

    protected $fillable = [
        'member_id',
        'certificate_type',
        'title',
        'issuer',
        'issue_date',
        'certificate_number',
        'file_asset_id',
        'ukt_event_id',
        'ukt_result_id',
        'verification_status',
        'verification_token',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function fileAsset(): BelongsTo
    {
        return $this->belongsTo(FileAsset::class, 'file_asset_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'verified_by');
    }

    public function isEditableByOwner(): bool
    {
        return in_array($this->verification_status, [
            self::STATUS_DRAFT,
            self::STATUS_NEEDS_REVISION,
        ], true);
    }
}
