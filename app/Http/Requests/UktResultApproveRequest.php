<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi pengesahan hasil UKT (U39). */
class UktResultApproveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:2000'],
            'target_level_id' => ['nullable', 'integer', 'exists:member_levels,id'],
        ];
    }
}
