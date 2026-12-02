<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nbdts' => ['required', 'string', 'regex:/^\d+\.145$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'nbdts.required' => 'NBDTS wajib diisi.',
            'nbdts.regex' => 'Format NBDTS tidak valid. Contoh: 1.145.',
        ];
    }
}
