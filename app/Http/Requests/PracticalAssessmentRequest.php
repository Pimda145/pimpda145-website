<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi nilai praktik (U34/U35). */
class PracticalAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('patch');

        return [
            'registration_id' => [$isUpdate ? 'sometimes' : 'required', 'integer', 'exists:ukt_registrations,id'],
            'rubric_version' => ['nullable', 'string', 'max:100'],
            'scores' => [$isUpdate ? 'sometimes' : 'required', 'array', 'min:1'],
            'scores.*.category' => ['required_with:scores', 'string', 'max:100'],
            'scores.*.score' => ['required_with:scores', 'numeric', 'min:0'],
            'scores.*.max_score' => ['nullable', 'numeric', 'min:0'],
            'scores.*.note' => ['nullable', 'string', 'max:500'],
            'assessment_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
