<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\MemberEvaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah evaluasi pembinaan (B17–B18). */
class EvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $branch = $this->route('branch');

        if ($branch === null) {
            return false;
        }

        return Gate::allows('createEvaluation', $branch);
    }

    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'evaluation_date' => ['required', 'date', 'before_or_equal:today'],
            'observation' => ['nullable', 'string', 'max:5000'],
            'follow_up' => ['nullable', 'string', 'max:5000'],
            'visibility' => ['nullable', 'string', 'in:'.implode(',', MemberEvaluation::VISIBILITIES)],
        ];
    }
}
