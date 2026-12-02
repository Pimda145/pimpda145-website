<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah cabang (B2–B3): Admin only, status tidak diisi dari form. */
class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('post')
            ? Gate::allows('branch.create')
            : Gate::allows('branch.edit');
    }

    public function rules(): array
    {
        $branch = $this->route('branch');

        return [
            'branch_code' => [
                'required', 'string', 'max:50',
                'regex:/^[A-Za-z0-9][A-Za-z0-9 _-]*$/',
                'unique:branches,branch_code'.($branch !== null ? ','.$branch->id : ''),
            ],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'contact' => ['nullable', 'string', 'max:255'],
            'schedule_text' => ['nullable', 'string', 'max:2000'],
            'public_visibility' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_code.regex' => 'Kode cabang hanya boleh berisi huruf, angka, spasi, tanda hubung, dan garis bawah.',
        ];
    }
}
