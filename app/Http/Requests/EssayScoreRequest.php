<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi penilaian esai manual (U32). */
class EssayScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'scores.*.score' => ['required', 'numeric', 'min:0'],
            'scores.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
