<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\MemberService;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * M4 / A-04 — ubah data anggota.
 *
 * Dua aturan field sekaligus, dipilih dari permission pemanggil:
 * - Admin (`member.edit`): semua field profil Admin (MemberService::
 *   ADMIN_EDITABLE_FIELDS).
 * - Anggota atas dirinya sendiri (`profile.edit.own`): hanya field
 *   mandiri (MemberService::SELF_EDITABLE_FIELDS).
 *
 * Field terkunci (NBDTS, tingkatan resmi, status akun/keanggotaan) yang
 * dikirim dalam request DITOLAK dengan 422 — bukan diabaikan diam-diam —
 * agar klien tahu percobaannya gagal (PERMISSION-MATRIX §3.2, F-05).
 */
class UpdateMemberRequest extends FormRequest
{
    /** Field yang tidak boleh diubah lewat endpoint ini oleh siapa pun. */
    public const LOCKED_FIELDS = [
        'nbdts',
        'current_level_id',
        'level_id',
        'account_status',
        'membership_status',
        'password_hash',
        'must_change_password',
    ];

    /** Field tambahan yang terkunci untuk edit-mandiri anggota. */
    public const SELF_LOCKED_FIELDS = [
        'birth_place',
        'birth_date',
        'joined_at',
        // `photo_path` mentah tetap terkunci: foto profil diunggah lewat
        // jalur khusus (UploadProfilePhotoRequest, field `photo`) dan
        // path ditentukan server (revisi 2026-12-03).
        'photo_path',
        'guardian_name',
        'guardian_contact',
    ];

    public function authorize(): bool
    {
        $member = $this->route('member');

        return $member !== null && $this->user()->can('update', $member);
    }

    public function isAdminEdit(): bool
    {
        return app(PermissionService::class)->has($this->user(), 'member.edit');
    }

    public function rules(): array
    {
        $allowed = $this->isAdminEdit()
            ? MemberService::ADMIN_EDITABLE_FIELDS
            : MemberService::SELF_EDITABLE_FIELDS;

        $rules = [];

        foreach ($allowed as $field) {
            $rules[$field] = match ($field) {
                'full_name' => ['sometimes', 'required', 'string', 'max:255'],
                'birth_date', 'joined_at' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
                'email' => ['sometimes', 'nullable', 'email', 'max:255'],
                'address' => ['sometimes', 'nullable', 'string', 'max:2000'],
                'birth_place' => ['sometimes', 'nullable', 'string', 'max:100'],
                'phone', 'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
                default => ['sometimes', 'nullable', 'string', 'max:255'],
            };
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $locked = self::LOCKED_FIELDS;

            if (! $this->isAdminEdit()) {
                $locked = array_merge($locked, self::SELF_LOCKED_FIELDS);
            }

            foreach ($locked as $field) {
                if (array_key_exists($field, $this->all())) {
                    $validator->errors()->add(
                        $field,
                        "Field {$field} tidak dapat diubah lewat endpoint ini.",
                    );
                }
            }
        });
    }
}
