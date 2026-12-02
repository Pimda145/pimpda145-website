<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi sesi ujian teori (U26/U28). */
class ExamSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('patch');

        return [
            'question_bank_id' => [$isUpdate ? 'sometimes' : 'nullable', 'integer', 'exists:question_banks,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'starts_at' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'ends_at' => [$isUpdate ? 'sometimes' : 'required', 'date', 'after:starts_at'],
            'duration_minutes' => [$isUpdate ? 'sometimes' : 'required', 'integer', 'min:1', 'max:1440'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:10'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'in:draft,scheduled,open,closed'],
        ];
    }
}
