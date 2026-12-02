<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Akun login anggota/admin PIMPDA 145.
 *
 * Username adalah NBDTS format `n.145` (D-002, D-003): unik, permanen,
 * tidak pernah dipakai ulang. Password hanya disimpan sebagai hash adaptif
 * di `password_hash` (D-016) — tidak pernah plaintext, tidak pernah
 * ditampilkan ke Admin.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.1
 */
class Account extends Authenticatable
{
    use HasFactory, SoftDeletes;

    public const STATUS_PENDING_ACTIVATION = 'pending_activation';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_LOCKED = 'locked';

    /** Status yang diizinkan di kolom `account_status`. */
    public const STATUSES = [
        self::STATUS_PENDING_ACTIVATION,
        self::STATUS_ACTIVE,
        self::STATUS_SUSPENDED,
        self::STATUS_INACTIVE,
        self::STATUS_LOCKED,
    ];

    /** Status yang tidak boleh memakai halaman terlindungi. */
    public const BLOCKED_STATUSES = [
        self::STATUS_SUSPENDED,
        self::STATUS_INACTIVE,
        self::STATUS_LOCKED,
    ];

    protected $table = 'accounts';

    protected $fillable = [
        'nbdts',
        'password_hash',
        'account_status',
        'must_change_password',
        'recovery_contact',
        'recovery_contact_verified_at',
        'last_login_at',
        'password_changed_at',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'must_change_password' => 'boolean',
            'recovery_contact_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    /**
     * Laravel memanggil method ini untuk mengambil hash password saat
     * verifikasi login. Kolom kami bernama `password_hash`, bukan `password`.
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class, 'account_id');
    }

    public function accountPermissions(): HasMany
    {
        return $this->hasMany(AccountPermission::class, 'account_id');
    }

    public function level(): HasOneThrough
    {
        return $this->hasOneThrough(
            MemberLevel::class,
            Member::class,
            'account_id',
            'id',
            'id',
            'current_level_id',
        );
    }

    public function isActive(): bool
    {
        return $this->account_status === self::STATUS_ACTIVE;
    }

    public function isPendingActivation(): bool
    {
        return $this->account_status === self::STATUS_PENDING_ACTIVATION;
    }

    public function isBlocked(): bool
    {
        return in_array($this->account_status, self::BLOCKED_STATUSES, true);
    }

    /**
     * Akun boleh login bila aktif, atau menunggu aktivasi (hanya untuk
     * mengganti password pertama — lihat middleware EnsureAccountActive).
     */
    public function canAttemptLogin(): bool
    {
        return $this->isActive() || $this->isPendingActivation();
    }
}
