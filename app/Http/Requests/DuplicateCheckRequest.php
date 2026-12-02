<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * M9 — pemeriksaan duplikasi sebelum pembuatan anggota (F-04 langkah 2).
 * Hasilnya peringatan, bukan keputusan; Admin mengonfirmasi.
 */
class DuplicateCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('member.create');
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
