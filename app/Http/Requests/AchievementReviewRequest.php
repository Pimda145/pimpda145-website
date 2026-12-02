<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Tinjau prestasi (H6): approve / request correction / reject + alasan. */
class AchievementReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('achievement.review');
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approved,needs_revision,rejected'],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:decision,needs_revision,rejected'],
        ];
    }
}
