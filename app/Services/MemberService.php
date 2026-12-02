<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\MemberLevel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Logika keanggotaan Tahap 05: pencarian/daftar anggota, pembuatan akun
 * anggota (via NbdtsAllocator), perubahan profil dengan audit, deteksi
 * duplikasi (peringatan, bukan blokir mutlak — API-CONTRACTS.md M2/M9),
 * dan statistik dashboard Admin (dari data nyata).
 *
 * Aturan penguncian field (PERMISSION-MATRIX §3.2, USER-FLOWS F-05):
 * NBDTS dan tingkatan resmi TIDAK PERNAH diubah lewat layanan ini —
 * tingkatan hanya berubah setelah pengesahan UKT (D-013).
 */
class MemberService
{
    /**
     * Field profil yang BOLEH diubah Admin pada data anggota lain.
     * NBDTS, tingkatan, dan status akun sengaja tidak ada di sini.
     */
    public const ADMIN_EDITABLE_FIELDS = [
        'full_name',
        'birth_place',
        'birth_date',
        'education_name',
        'address',
        'phone',
        'email',
        'joined_at',
        'emergency_contact_name',
        'emergency_contact_phone',
        'guardian_name',
        'guardian_contact',
    ];

    /**
     * Field profil yang BOLEH diubah anggota atas dirinya sendiri
     * (USER-FLOWS F-05a + API-CONTRACTS M12). Nama lengkap diizinkan
     * (koreksi ejaan oleh pemilik data); tanggal/tempat lahir, data wali,
     * dan tanggal bergabung terkunci karena dipakai identitas/duplikasi
     * (U-016/U-019 masih menunggu keputusan final).
     */
    public const SELF_EDITABLE_FIELDS = [
        'full_name',
        'phone',
        'address',
        'email',
        'education_name',
        'emergency_contact_name',
        'emergency_contact_phone',
    ];

    public function __construct(
        private readonly AccountService $accounts,
        private readonly AuditService $audit,
    ) {}

    /**
     * Daftar anggota dengan pencarian (NBDTS/nama) dan filter
     * (tingkatan, status akun), plus pagination (API-CONTRACTS M1, §3.4).
     *
     * @param  array{q?:string, level_id?:int, status?:string, sort?:string}  $filters
     */
    public function searchMembers(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, 100));

        $query = Member::query()
            ->with(['account', 'level'])
            ->join('accounts', 'accounts.id', '=', 'members.account_id')
            ->whereNull('accounts.deleted_at')
            ->select('members.*');

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $query->where(function ($w) use ($q): void {
                $w->where('members.full_name', 'like', "%{$q}%")
                    ->orWhere('accounts.nbdts', 'like', "%{$q}%");
            });
        }

        if (! empty($filters['level_id'])) {
            $query->where('members.current_level_id', (int) $filters['level_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('accounts.account_status', (string) $filters['status']);
        }

        match ($filters['sort'] ?? 'newest') {
            'name' => $query->orderBy('members.full_name')->orderBy('members.id'),
            // NBDTS diurutkan berdasarkan urutan alokasi (accounts.id),
            // bukan leksikografis ("10.145" < "2.145" bila string).
            'nbdts' => $query->orderBy('accounts.id'),
            default => $query->orderByDesc('members.created_at')->orderByDesc('members.id'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Buat akun anggota baru: alokasi NBDTS atomik + password sementara.
     * Password sementara dikembalikan SEKALI ke pemanggil (Admin
     * menyerahkan langsung ke pemilik akun — kanal menunggu N-007) dan
     * tidak pernah dicatat di log.
     *
     * @return array{account: Account, temporary_password: string}
     */
    public function createMember(
        string $levelCode,
        array $profile,
        Account $actor,
        ?string $reason = null,
    ): array {
        $temporary = Str::password(12, letters: true, numbers: true, symbols: false, spaces: false);

        $account = $this->accounts->createMemberAccount(
            $levelCode,
            $temporary,
            $profile,
            $actor,
            $reason,
        );

        return ['account' => $account, 'temporary_password' => $temporary];
    }

    /**
     * Kandidat duplikat untuk peringatan M9/F-04 langkah 2: nama lengkap
     * yang sama (case-insensitive) DAN (tanggal lahir sama ATAU telepon
     * sama). Bila tanggal lahir dan telepon tidak diisi, nama yang sama
     * saja sudah menjadi kandidat. Ini peringatan — keputusan tetap di
     * tangan Admin.
     */
    public function duplicateCandidates(
        string $fullName,
        ?string $birthDate,
        ?string $phone,
    ): Collection {
        $name = mb_strtolower(trim($fullName));

        $query = Member::query()
            ->with(['account', 'level'])
            ->whereRaw('LOWER(full_name) = ?', [$name]);

        if ($birthDate !== null || $phone !== null) {
            $query->where(function ($w) use ($birthDate, $phone): void {
                if ($birthDate !== null) {
                    $w->orWhereDate('birth_date', $birthDate);
                }

                if ($phone !== null && trim($phone) !== '') {
                    $w->orWhere('phone', trim($phone));
                }
            });
        }

        return $query->orderBy('full_name')->get();
    }

    /**
     * Ubah field profil yang diizinkan + audit perubahan (hanya field
     * yang benar-benar berubah). Field terkunci sudah disaring di
     * FormRequest; di sini disaring ulang sebagai pertahanan berlapis.
     *
     * @param  array  $data  field yang diminta diubah
     * @param  bool  $isAdminEdit  true = aturan Admin, false = aturan edit-mandiri
     */
    public function updateProfile(
        Member $member,
        array $data,
        Account $actor,
        bool $isAdminEdit,
        ?Request $request = null,
    ): Member {
        $allowed = $isAdminEdit ? self::ADMIN_EDITABLE_FIELDS : self::SELF_EDITABLE_FIELDS;

        $changes = array_intersect_key($data, array_flip($allowed));

        // Normalisasi tanggal kosong menjadi null.
        foreach (['birth_date', 'joined_at'] as $dateField) {
            if (array_key_exists($dateField, $changes) && $changes[$dateField] === '') {
                $changes[$dateField] = null;
            }
        }

        $before = [];
        $after = [];

        foreach ($changes as $field => $value) {
            $old = $member->getAttribute($field);
            $oldComparable = $old instanceof \DateTimeInterface ? $old->format('Y-m-d') : $old;
            $newComparable = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;

            if ((string) ($oldComparable ?? '') !== (string) ($newComparable ?? '')) {
                $before[$field] = $oldComparable;
                $after[$field] = $newComparable;
            }
        }

        if ($after === []) {
            return $member;
        }

        $member->update($after);

        $this->audit->log(
            $actor,
            'member.profile.update',
            'members',
            $member->id,
            $before,
            $after,
            $isAdminEdit ? 'Perubahan data anggota oleh Admin.' : 'Perubahan profil sendiri.',
            $request,
        );

        return $member->fresh();
    }

    /** Statistik jumlah anggota per klasifikasi (data nyata, A-01). */
    public function countsByLevel(): Collection
    {
        return MemberLevel::query()
            ->orderBy('ordinal')
            ->withCount(['members as members_count' => function ($query): void {
                $query->whereNull('members.deleted_at');
            }])
            ->get()
            ->map(fn (MemberLevel $level): array => [
                'level' => $level,
                'total' => $level->members_count,
            ]);
    }

    /** Statistik jumlah akun per status (data nyata, A-01). */
    public function countsByAccountStatus(): array
    {
        $counts = Account::query()
            ->selectRaw('account_status, COUNT(*) as total')
            ->groupBy('account_status')
            ->pluck('total', 'account_status')
            ->all();

        $result = [];

        foreach (Account::STATUSES as $status) {
            $result[$status] = (int) ($counts[$status] ?? 0);
        }

        return $result;
    }

    /** Aktivitas terbaru dari audit log (tanpa data sensitif, A-01). */
    public function recentActivity(int $limit = 10): Collection
    {
        return AuditLog::query()
            ->with('actor.member')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /** Audit log yang relevan dengan satu anggota (detail A-04). */
    public function auditForMember(Member $member, int $limit = 20): Collection
    {
        $accountId = (int) $member->account_id;

        return AuditLog::query()
            ->with('actor.member')
            ->where(function ($query) use ($member, $accountId): void {
                $query->where(function ($w) use ($member): void {
                    $w->where('entity_type', 'members')->where('entity_id', $member->id);
                })->orWhere(function ($w) use ($accountId): void {
                    $w->where('entity_type', 'accounts')->where('entity_id', $accountId);
                })->orWhere(function ($w) use ($accountId): void {
                    $w->where('entity_type', 'account_permissions')->where('entity_id', $accountId);
                })->orWhere('actor_account_id', $accountId);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
