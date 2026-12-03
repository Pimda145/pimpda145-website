<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Achievement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah prestasi (H2, H4): anggota mengajukan prestasi sendiri. */
class AchievementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('achievement.submit.own');
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';

        $rules = [
            'event_name' => [$required, 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'event_date' => ['nullable', 'date', 'before_or_equal:today'],
            'event_level' => ['nullable', 'string', 'max:100'],
            'participation_type' => [$required, 'string', 'in:'.implode(',', Achievement::PARTICIPATION_TYPES)],
            'sport' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'class_name' => ['nullable', 'string', 'max:100'],
            'age_group' => ['nullable', 'string', 'max:100'],
            'result' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];

        // Bukti boleh dilampirkan langsung di formulir buat prestasi (POST saja).
        // Tetap opsional saat membuat draft; wajib sebelum dikirim untuk ditinjau.
        if ($this->isMethod('post')) {
            $rules['file'] = [
                'nullable', 'file',
                'max:'.\App\Services\FileService::MAX_DOCUMENT_KB,
                'mimes:'.implode(',', \App\Services\FileService::DOCUMENT_EXTENSIONS),
            ];
        }

        return $rules;
    }
}
