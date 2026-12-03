<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\UktEvent;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi event UKT (U2/U4). Semua angka kebijakan (biaya, kuota,
 * bobot, ambang) adalah konfigurasi per event — nullable, tanpa
 * nilai default yang mengikat (U-006, U-009, U-010).
 */
class UktEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('patch');

        return [
            'event_code' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:50', 'unique:ukt_events,event_code'.($this->route('event') ? ','.$this->route('event')->id : '')],
            'event_type' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:'.implode(',', UktEvent::TYPES)],
            'title' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'organizer_ref' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'registration_open_at' => ['nullable', 'date'],
            'registration_close_at' => ['nullable', 'date', 'after_or_equal:registration_open_at'],
            'fee' => ['nullable', 'numeric', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:1'],
            'requirements' => ['nullable', 'string'],
            'eligibility_config' => ['nullable', 'array'],
            'eligibility_config.min_level_code' => ['nullable', 'string', 'max:50', 'exists:member_levels,code'],
            'eligibility_config.target_level_code' => ['nullable', 'string', 'max:50', 'exists:member_levels,code'],
            'eligibility_config.branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'eligibility_config.practical_required' => ['nullable', 'boolean'],
            'scoring_config' => ['nullable', 'array'],
            'scoring_config.theory_weight' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'scoring_config.practical_weight' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'scoring_config.passing_threshold' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scoring_config.remedial_policy' => ['nullable', 'string', 'max:100'],
            'scoring_config.max_attempts' => ['nullable', 'integer', 'min:1'],
            'scoring_config.theory_duration_minutes' => ['nullable', 'integer', 'min:1'],
            'scoring_config.theory_question_count' => ['nullable', 'integer', 'min:1'],
            'scoring_config.question_order' => ['nullable', 'string', 'in:sequential,random'],
            'scoring_config.rubric_config' => ['nullable'],
            'scoring_config.waitlist_enabled' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
