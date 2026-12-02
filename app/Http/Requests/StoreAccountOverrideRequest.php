<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Beri/cabut pengecualian permission per akun (endpoint L9).
 * Alasan wajib — pengecualian diaudit.
 */
class StoreAccountOverrideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('permission.manage');
    }

    public function rules(): array
    {
        return [
            'permission_id' => ['required', 'integer', 'exists:permissions,id'],
            'is_granted' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function messages(): array
    {
        return [
            'permission_id.required' => 'Permission wajib dipilih.',
            'permission_id.exists' => 'Permission tidak ditemukan.',
            'is_granted.required' => 'Jenis pengecualian (grant/revoke) wajib diisi.',
            'reason.required' => 'Alasan pengecualian wajib diisi.',
        ];
    }
}
