<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi soal UKT (U22/U23). */
class QuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Buang baris pilihan kosong dari form web sebelum validasi.
        $options = $this->input('options');

        if (is_array($options)) {
            $filtered = array_values(array_filter(
                $options,
                fn ($option): bool => is_array($option) && trim((string) ($option['text'] ?? '')) !== '',
            ));

            $this->merge(['options' => $filtered]);
        }
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('patch');

        return [
            'category' => ['nullable', 'string', 'in:'.implode(',', QuestionBank::CATEGORIES)],
            'question_type' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:'.implode(',', Question::TYPES)],
            'question_text' => [$isUpdate ? 'sometimes' : 'required', 'string'],
            'points' => ['nullable', 'integer', 'min:1', 'max:100'],
            'options' => ['nullable', 'array', 'min:2'],
            'options.*.text' => ['required_with:options', 'string'],
            'options.*.is_correct' => ['nullable', 'boolean'],
        ];
    }
}
