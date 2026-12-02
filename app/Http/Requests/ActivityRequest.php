<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah kegiatan (C13–C14): pengelola kegiatan. */
class ActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('activity.manage');
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:activity_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'target_audience' => ['nullable', 'string', 'max:255'],
            'requirements' => ['nullable', 'string', 'max:2000'],
            'contact_info' => ['nullable', 'string', 'max:255'],
            'registration_enabled' => ['nullable', 'boolean'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'registration_open_at' => ['nullable', 'date'],
            'registration_close_at' => ['nullable', 'date', 'after:registration_open_at'],
        ];
    }
}
