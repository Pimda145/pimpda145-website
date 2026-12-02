<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi koreksi pasca-pengesahan (U40) — alasan wajib. */
class UktResultCorrectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'theory_score' => ['nullable', 'numeric', 'min:0'],
            'practical_score' => ['nullable', 'numeric', 'min:0'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
