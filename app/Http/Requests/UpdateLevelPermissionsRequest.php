<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Ganti seluruh permission dasar satu klasifikasi (endpoint L6).
 * Alasan wajib — perubahan permission diaudit.
 */
class UpdateLevelPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('permission.manage');
    }

    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array'],
            'permissions.*' => ['boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'permissions.required' => 'Daftar permission wajib diisi.',
            'reason.required' => 'Alasan perubahan permission wajib diisi.',
        ];
    }
}
