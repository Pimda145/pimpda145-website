<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DuplicateCheckRequest;
use App\Http\Requests\MemberStatusRequest;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UploadProfilePhotoRequest;
use App\Models\Account;
use App\Models\Member;
use App\Services\AccountService;
use App\Services\MemberService;
use App\Services\ProfilePhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal anggota — Tahap 05 (API-CONTRACTS.md §7.3, M1–M12).
 * Envelope: { success, data, meta, errors } (§3.1). Semua endpoint memakai
 * session web + CSRF; otorisasi diperiksa di backend (Policy/Gate).
 */
class ApiMemberController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly MemberService $members,
        private readonly ProfilePhotoService $photos,
    ) {}

    /** M1 — daftar anggota + pencarian (NBDTS/nama/tingkatan/status). */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'level_id' => ['nullable', 'integer', 'exists:member_levels,id'],
            'status' => ['nullable', 'string', 'in:'.implode(',', Account::STATUSES)],
            'sort' => ['nullable', 'string', 'in:newest,name,nbdts'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->members->searchMembers([
            'q' => $request->query('q'),
            'level_id' => $request->query('level_id') !== null ? (int) $request->query('level_id') : null,
            'status' => $request->query('status'),
            'sort' => $request->query('sort', 'newest'),
        ], (int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Member $member): array => $this->memberSummary($member))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /**
     * M2 — buat akun anggota baru (F-04). NBDTS dialokasikan atomik;
     * status awal menunggu aktivasi; password sementara dikembalikan
     * SEKALI di response ini. Bila kandidat duplikat ditemukan dan Admin
     * belum mengonfirmasi → 409 dengan daftar kandidat (peringatan,
     * bukan blokir mutlak).
     */
    public function store(StoreMemberRequest $request): JsonResponse
    {
        $data = $request->validated();

        $candidates = $this->members->duplicateCandidates(
            $data['full_name'],
            $data['birth_date'] ?? null,
            $data['phone'] ?? null,
        );

        if ($candidates->isNotEmpty() && ! ($data['confirm_duplicate'] ?? false)) {
            return response()->json([
                'success' => false,
                'data' => [
                    'candidates' => $candidates->map(fn (Member $member): array => $this->memberSummary($member))->all(),
                ],
                'meta' => null,
                'errors' => [
                    'code' => 'DUPLICATE_WARNING',
                    'message' => 'Ditemukan calon anggota dengan identitas yang sama. Periksa daftar kandidat; kirim ulang dengan confirm_duplicate=true bila memang bukan duplikat.',
                ],
            ], 409);
        }

        $result = $this->members->createMember(
            $data['level_code'],
            $request->profileData(),
            $request->user(),
            'Pembuatan anggota baru oleh Admin.',
        );

        /** @var Account $account */
        $account = $result['account'];
        $member = $account->member()->with('level')->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => [
                'account' => [
                    'id' => $account->id,
                    'nbdts' => $account->nbdts,
                    'account_status' => $account->account_status,
                    'must_change_password' => true,
                ],
                'member' => $this->memberSummary($member),
                'temporary_password' => $result['temporary_password'],
                'note' => 'Password sementara ini hanya ditampilkan sekali. Serahkan langsung ke pemilik akun; pemilik wajib menggantinya saat login pertama.',
            ],
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    /** M3 — profil anggota. Policy: `member.view` atau milik sendiri. */
    public function show(Request $request, Member $member): JsonResponse
    {
        $this->authorize('view', $member);

        return response()->json([
            'success' => true,
            'data' => $this->memberDetail($member),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /**
     * M4 — ubah data anggota. Admin memakai aturan Admin; anggota atas
     * dirinya sendiri memakai aturan edit-mandiri (lihat
     * UpdateMemberRequest). NBDTS/tingkatan tidak pernah berubah.
     */
    public function update(UpdateMemberRequest $request, Member $member): JsonResponse
    {
        $updated = $this->members->updateProfile(
            $member,
            $request->validated(),
            $request->user(),
            $request->isAdminEdit(),
            $request,
        );

        return response()->json([
            'success' => true,
            'data' => $this->memberDetail($updated),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** M5 — tangguhkan akun anggota. */
    public function suspend(MemberStatusRequest $request, Member $member): JsonResponse
    {
        $this->authorize('suspend', $member);

        return $this->changeMemberStatus($request, $member, Account::STATUS_SUSPENDED);
    }

    /** M6 — aktifkan kembali akun anggota. */
    public function activate(MemberStatusRequest $request, Member $member): JsonResponse
    {
        $this->authorize('activate', $member);

        return $this->changeMemberStatus($request, $member, Account::STATUS_ACTIVE);
    }

    /** M7 — arsipkan anggota (status akun → nonaktif; NBDTS tidak dipakai ulang). */
    public function archive(MemberStatusRequest $request, Member $member): JsonResponse
    {
        $this->authorize('archive', $member);

        return $this->changeMemberStatus($request, $member, Account::STATUS_INACTIVE);
    }

    /**
     * Terbitkan password sementara untuk satu akun (F-03 jalur Admin).
     * Password sementara dikembalikan SEKALI di response ini agar Admin
     * dapat menyerahkannya langsung ke pemilik akun — tidak pernah dicatat
     * di log dan tidak pernah ditampilkan lagi.
     */
    public function resetPassword(Request $request, Account $account): JsonResponse
    {
        $this->authorize('resetPassword', $account->member ?? new Member(['account_id' => $account->id]));

        $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $temporary = $this->accounts->issueTemporaryPassword(
            $account,
            $request->user(),
            $request->input('reason'),
            $request,
        );

        return response()->json([
            'success' => true,
            'data' => [
                'account_id' => $account->id,
                'nbdts' => $account->nbdts,
                'temporary_password' => $temporary,
                'must_change_password' => true,
                'note' => 'Password sementara ini hanya ditampilkan sekali. Serahkan langsung ke pemilik akun; pemilik wajib menggantinya saat login pertama.',
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** M9 — pemeriksaan duplikasi (peringatan, bukan keputusan). */
    public function duplicateCheck(DuplicateCheckRequest $request): JsonResponse
    {
        $data = $request->validated();

        $candidates = $this->members->duplicateCandidates(
            $data['full_name'],
            $data['birth_date'] ?? null,
            $data['phone'] ?? null,
        );

        return response()->json([
            'success' => true,
            'data' => [
                'candidates' => $candidates->map(fn (Member $member): array => $this->memberSummary($member))->all(),
            ],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** M10 — riwayat perubahan tingkatan satu anggota (append-only). */
    public function rankHistory(Request $request, Member $member): JsonResponse
    {
        $this->authorize('view', $member);

        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $member->rankHistories()
            ->with(['fromLevel', 'toLevel', 'approvedBy'])
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->paginate((int) ($request->query('per_page') ?? 15));

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn ($history): array => [
                'id' => $history->id,
                'from_level' => $history->fromLevel === null ? null : [
                    'code' => $history->fromLevel->code,
                    'name' => $history->fromLevel->name,
                ],
                'to_level' => [
                    'code' => $history->toLevel->code,
                    'name' => $history->toLevel->name,
                ],
                'approval_reference' => $history->approval_reference,
                'effective_at' => $history->effective_at?->toDateTimeString(),
                'approved_by_nbdts' => $history->approvedBy?->nbdts,
                'reason' => $history->reason,
            ])->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
            'errors' => null,
        ]);
    }

    /** M11 — profil sendiri. */
    public function profile(Request $request): JsonResponse
    {
        $member = $request->user()->member()->with(['account', 'level'])->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => $this->memberDetail($member),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** M12 — ubah profil sendiri (hanya field mandiri; field terkunci ditolak 422). */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $member = $request->user()->member()->firstOrFail();

        $updated = $this->members->updateProfile(
            $member,
            $request->validated(),
            $request->user(),
            false,
            $request,
        );

        return response()->json([
            'success' => true,
            'data' => $this->memberDetail($updated),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** M12a — unggah/ganti foto profil sendiri (jalur khusus, bukan `photo_path` mentah). */
    public function updateProfilePhoto(UploadProfilePhotoRequest $request): JsonResponse
    {
        $member = $request->user()->member()->firstOrFail();

        $updated = $this->photos->store(
            $member,
            $request->file('photo'),
            $request->user(),
            false,
            $request,
        );

        return response()->json([
            'success' => true,
            'data' => $this->memberDetail($updated),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** M4a — Admin mengatur/mengganti foto profil anggota mana pun. */
    public function updateMemberPhoto(UploadProfilePhotoRequest $request, Member $member): JsonResponse
    {
        $updated = $this->photos->store(
            $member,
            $request->file('photo'),
            $request->user(),
            true,
            $request,
        );

        return response()->json([
            'success' => true,
            'data' => $this->memberDetail($updated),
            'meta' => null,
            'errors' => null,
        ]);
    }

    private function changeMemberStatus(MemberStatusRequest $request, Member $member, string $newStatus): JsonResponse
    {
        $account = $member->account()->firstOrFail();

        try {
            $this->accounts->changeStatus(
                $account,
                $newStatus,
                $request->user(),
                $request->validated()['reason'],
                $request,
            );
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'data' => null,
                'meta' => null,
                'errors' => ['code' => 'BAD_REQUEST', 'message' => $e->getMessage()],
            ], 400);
        }

        // membership_status mengikuti status akun: nonaktif bila diarsip.
        if ($newStatus === Account::STATUS_INACTIVE && $member->membership_status !== 'inactive') {
            $member->update(['membership_status' => 'inactive']);
        }

        if ($newStatus === Account::STATUS_ACTIVE && $member->membership_status !== 'active') {
            $member->update(['membership_status' => 'active']);
        }

        return response()->json([
            'success' => true,
            'data' => $this->memberDetail($member->fresh()),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** Ringkasan anggota untuk daftar/kandidat duplikat (M1/M9). */
    private function memberSummary(Member $member): array
    {
        $member->loadMissing(['account', 'level']);

        return [
            'id' => $member->id,
            'full_name' => $member->full_name,
            'membership_status' => $member->membership_status,
            'level' => $member->level === null ? null : [
                'code' => $member->level->code,
                'name' => $member->level->name,
                'group_name' => $member->level->group_name,
                'melati_count' => $member->level->melati_count,
                'melati_label' => $member->level->melatiLabel(),
            ],
            'account' => $member->account === null ? null : [
                'id' => $member->account->id,
                'nbdts' => $member->account->nbdts,
                'account_status' => $member->account->account_status,
            ],
            'phone' => $member->phone,
            'birth_date' => $member->birth_date?->toDateString(),
            'joined_at' => $member->joined_at?->toDateString(),
        ];
    }

    /**
     * Detail profil lengkap (M3/M11/M12) — bentuk lama Tahap 04 dipertahankan:
     * `data.member` (profil + level) dan `data.account` (NBDTS + status),
     * tanpa password/hash.
     */
    private function memberDetail(Member $member): array
    {
        $member->loadMissing(['account', 'level']);
        $summary = $this->memberSummary($member);

        $account = $summary['account'];
        unset($summary['account']);

        $summary['birth_place'] = $member->birth_place;
        $summary['education_name'] = $member->education_name;
        $summary['address'] = $member->address;
        $summary['email'] = $member->email;
        // URL penayangan terotorisasi (null bila belum ada foto); path
        // storage mentah (`photo_path`) TIDAK PERNAH diekspos ke klien.
        $summary['photo_url'] = $member->photoUrl();
        $summary['emergency_contact_name'] = $member->emergency_contact_name;
        $summary['emergency_contact_phone'] = $member->emergency_contact_phone;
        $summary['rank_history_count'] = $member->rankHistories()->count();

        return [
            'member' => $summary,
            'account' => $account,
        ];
    }
}
