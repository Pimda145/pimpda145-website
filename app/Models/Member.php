<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Profil anggota. Satu profil per akun; satu identitas dipakai semua modul
 * (AGENTS.md §6). NBDTS TIDAK diduplikasi di tabel ini — dibaca lewat join
 * ke `accounts`.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §1.2
 */
class Member extends Model
{
    use SoftDeletes;

    protected $table = 'members';

    protected $fillable = [
        'account_id',
        'current_level_id',
        'full_name',
        'photo_path',
        'birth_place',
        'birth_date',
        'education_name',
        'address',
        'phone',
        'email',
        'membership_status',
        'joined_at',
        'emergency_contact_name',
        'emergency_contact_phone',
        'guardian_name',
        'guardian_contact',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'joined_at' => 'date',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    /**
     * URL penayangan foto profil lewat controller terotorisasi
     * (ProfilePhotoController) — BUKAN path storage mentah; `photo_path`
     * tidak pernah diekspos ke klien. Null bila belum ada foto (view
     * menampilkan placeholder inisial).
     */
    public function photoUrl(): ?string
    {
        if ($this->photo_path === null || $this->photo_path === '') {
            return null;
        }

        return route('profile.photo.show', $this);
    }

    /** Inisial nama untuk placeholder bila belum ada foto (maks. 2 huruf). */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->full_name ?? '')) ?: [];
        $initials = '';

        foreach ($words as $word) {
            if ($word !== '') {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
            }

            if (mb_strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : '?';
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(MemberLevel::class, 'current_level_id');
    }

    public function rankHistories(): HasMany
    {
        return $this->hasMany(RankHistory::class, 'member_id');
    }
}
