<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MemberStatusRequest;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Requests\UploadProfilePhotoRequest;
use App\Models\Account;
use App\Models\Member;
use App\Models\MemberLevel;
use App\Services\AccountService;
use App\Services\MemberService;
use App\Services\PermissionService;
use App\Services\ProfilePhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Panel Admin — Anggota (SITEMAP A-02, A-03, A-04).
 * Semua aksi memeriksa permission di backend; NBDTS tidak pernah diubah;
 * tingkatan resmi tidak diubah manual (D-013).
 */
class MemberController extends Controller
{
    public function __construct(
        private readonly MemberService $members,
        private readonly AccountService $accounts,
        private readonly PermissionService $permissions,
        private readonly ProfilePhotoService $photos,
    ) {}

    /** A-02 — daftar anggota + pencarian/filter + pagination. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Member::class);

        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'level_id' => ['nullable', 'integer', 'exists:member_levels,id'],
            'status' => ['nullable', 'string', 'in:'.implode(',', Account::STATUSES)],
            'sort' => ['nullable', 'string', 'in:newest,name,nbdts'],
        ]);

        $members = $this->members->searchMembers([
            'q' => $request->query('q'),
            'level_id' => $request->query('level_id') !== null ? (int) $request->query('level_id') : null,
            'status' => $request->query('status'),
            'sort' => $request->query('sort', 'newest'),
        ], 15);

        return view('admin.members.index', [
            'members' => $members,
            'levels' => MemberLevel::query()->orderBy('ordinal')->get(),
            'statuses' => Account::STATUSES,
            'filters' => $request->only(['q', 'level_id', 'status', 'sort']),
        ]);
    }

    /** A-03 — form tambah anggota. */
    public function create(): View
    {
        $this->authorize('create', Member::class);

        return view('admin.members.create', [
            'levels' => MemberLevel::query()->orderBy('ordinal')->get(),
        ]);
    }

    /** A-03 — simpan anggota baru (F-04). */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $candidates = $this->members->duplicateCandidates(
            $data['full_name'],
            $data['birth_date'] ?? null,
            $data['phone'] ?? null,
        );

        if ($candidates->isNotEmpty() && ! ($data['confirm_duplicate'] ?? false)) {
            return redirect()
                ->back()
                ->withInput()
                ->with('duplicate_candidates', $candidates)
                ->withErrors(['full_name' => 'Ditemukan calon anggota dengan identitas yang sama (lihat daftar di bawah). Centang konfirmasi bukan duplikat bila memang anggota baru.']);
        }

        $result = $this->members->createMember(
            $data['level_code'],
            $request->profileData(),
            $request->user(),
            'Pembuatan anggota baru oleh Admin.',
        );

        /** @var Account $account */
        $account = $result['account'];
        $member = $account->member()->firstOrFail();

        return redirect()
            ->route('admin.members.show', $member)
            ->with('status', "Anggota baru dibuat dengan NBDTS {$account->nbdts}.")
            ->with('temporary_password', $result['temporary_password']);
    }

    /** A-04 — detail anggota + riwayat tingkatan + audit log + izin. */
    public function show(Member $member): View
    {
        $this->authorize('view', $member);

        $member->loadMissing(['account', 'level']);

        return view('admin.members.show', [
            'member' => $member,
            'rankHistories' => $member->rankHistories()
                ->with(['fromLevel', 'toLevel', 'approvedBy'])
                ->orderByDesc('effective_at')
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
            'auditLogs' => $this->members->auditForMember($member),
            'overrides' => $member->account
                ? $member->account->accountPermissions ?? collect()
                : collect(),
            'effectivePermissions' => $member->account
                ? $this->permissions->effectivePermissions($member->account)->all()
                : [],
            // Hanya transisi yang diizinkan dari status saat ini yang
            // ditampilkan sebagai tombol aksi (sumber kebenaran yang sama
            // dengan penegakan backend di AccountService::changeStatus).
            'allowedStatusTransitions' => AccountService::allowedTransitions(
                $member->account?->account_status ?? '',
            ),
        ]);
    }

    /** A-04 — form ubah data anggota. */
    public function edit(Member $member): View
    {
        $this->authorize('update', $member);

        $member->loadMissing(['account', 'level']);

        return view('admin.members.edit', ['member' => $member]);
    }

    /** A-04 — simpan perubahan data anggota. */
    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $this->members->updateProfile(
            $member,
            $request->validated(),
            $request->user(),
            true,
            $request,
        );

        return redirect()
            ->route('admin.members.show', $member)
            ->with('status', 'Data anggota berhasil diperbarui.');
    }

    /** A-04 — Admin mengatur/mengganti foto profil anggota mana pun. */
    public function updatePhoto(UploadProfilePhotoRequest $request, Member $member): RedirectResponse
    {
        $this->photos->store(
            $member,
            $request->file('photo'),
            $request->user(),
            true,
            $request,
        );

        return redirect()
            ->route('admin.members.show', $member)
            ->with('status', 'Foto profil anggota berhasil diperbarui.');
    }

    /** A-04 — tangguhkan akun. */
    public function suspend(MemberStatusRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('suspend', $member);

        return $this->changeStatus($request, $member, Account::STATUS_SUSPENDED, 'ditangguhkan');
    }

    /** A-04 — aktifkan kembali akun. */
    public function activate(MemberStatusRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('activate', $member);

        return $this->changeStatus($request, $member, Account::STATUS_ACTIVE, 'diaktifkan kembali');
    }

    /** A-04 — arsipkan anggota (NBDTS tidak dipakai ulang). */
    public function archive(MemberStatusRequest $request, Member $member): RedirectResponse
    {
        $this->authorize('archive', $member);

        return $this->changeStatus($request, $member, Account::STATUS_INACTIVE, 'diarsipkan');
    }

    /** A-04 — terbitkan password sementara (ditampilkan sekali). */
    public function resetPassword(Request $request, Member $member): RedirectResponse
    {
        $this->authorize('resetPassword', $member);

        $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        $account = $member->account()->firstOrFail();

        $temporary = $this->accounts->issueTemporaryPassword(
            $account,
            $request->user(),
            $request->input('reason'),
            $request,
        );

        return redirect()
            ->route('admin.members.show', $member)
            ->with('status', 'Password sementara diterbitkan untuk '.$account->nbdts.'.')
            ->with('temporary_password', $temporary);
    }

    private function changeStatus(MemberStatusRequest $request, Member $member, string $newStatus, string $verb): RedirectResponse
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
            return redirect()
                ->back()
                ->withErrors(['status' => $e->getMessage()]);
        }

        if ($newStatus === Account::STATUS_INACTIVE && $member->membership_status !== 'inactive') {
            $member->update(['membership_status' => 'inactive']);
        }

        if ($newStatus === Account::STATUS_ACTIVE && $member->membership_status !== 'active') {
            $member->update(['membership_status' => 'active']);
        }

        return redirect()
            ->route('admin.members.show', $member)
            ->with('status', "Akun {$account->nbdts} berhasil {$verb}.");
    }
}
