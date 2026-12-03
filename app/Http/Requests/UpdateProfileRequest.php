<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\MemberService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * M12 / M-12 — anggota mengubah profilnya sendiri.
 * Hanya field mandiri (MemberService::SELF_EDITABLE_FIELDS) yang diterima.
 * Field terkunci — NBDTS, tingkatan resmi, status akun/keanggotaan,
 * tanggal/tempat lahir, data wali, tanggal bergabung, foto — yang dikirim
 * DITOLAK dengan 422 (PERMISSION-MATRIX §3.2, F-05a). Foto profil
 * diunggah lewat jalur KHUSUS (UploadProfilePhotoRequest, field `photo`);
 * pengiriman `photo_path` mentah TETAP ditolak di sini karena path
 * ditentukan server, bukan klien (revisi 2026-12-03).
 */
class UpdateProfileRequest extends FormRequest
{
    public const LOCKED_FIELDS = [
        'nbdts',
        'current_level_id',
        'level_id',
        'account_status',
        'membership_status',
        'password_hash',
        'must_change_password',
        'birth_place',
        'birth_date',
        'joined_at',
        'photo_path',
        'guardian_name',
        'guardian_contact',
    ];

    public function authorize(): bool
    {
        return Gate::allows('profile.edit.own');
    }

    public function rules(): array
    {
        $rules = [];

        foreach (MemberService::SELF_EDITABLE_FIELDS as $field) {
            $rules[$field] = match ($field) {
                'full_name' => ['sometimes', 'required', 'string', 'max:255'],
                'email' => ['sometimes', 'nullable', 'email', 'max:255'],
                'address' => ['sometimes', 'nullable', 'string', 'max:2000'],
                'phone', 'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
                default => ['sometimes', 'nullable', 'string', 'max:255'],
            };
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (self::LOCKED_FIELDS as $field) {
                if (array_key_exists($field, $this->all())) {
                    $validator->errors()->add(
                        $field,
                        "Field {$field} tidak dapat diubah sendiri.",
                    );
                }
            }
        });
    }
}
