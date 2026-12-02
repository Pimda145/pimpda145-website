<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah materi (C1–C2): pengelola konten. Status tidak diisi dari form. */
class MaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('content.create');
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:material_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'target_levels' => ['nullable', 'array'],
            'target_levels.*' => ['string', 'exists:member_levels,code'],
            'is_required' => ['nullable', 'boolean'],
        ];
    }
}
