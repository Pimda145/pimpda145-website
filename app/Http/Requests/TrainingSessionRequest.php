<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\TrainingSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah sesi latihan (B11–B12): pengelola cabang terkait. */
class TrainingSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $branch = $this->route('branch');

        if ($branch === null) {
            return false;
        }

        return Gate::allows('manageSession', $branch);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'venue' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'in:'.implode(',', TrainingSession::STATUSES)],
        ];
    }
}
