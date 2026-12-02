<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Login memakai NBDTS format `n.145` + password.
 * Pesan error dibuat generik agar tidak membocorkan apakah NBDTS terdaftar
 * (REQ-AUTH-01, F-01).
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nbdts' => ['required', 'string', 'regex:/^\d+\.145$/'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nbdts.required' => 'NBDTS wajib diisi.',
            'nbdts.regex' => 'Format NBDTS tidak valid. Contoh: 1.145.',
            'password.required' => 'Password wajib diisi.',
        ];
    }
}
