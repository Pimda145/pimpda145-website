<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi review hasil UKT (U38). */
class UktResultReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:ready_for_approval,return_for_correction'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
