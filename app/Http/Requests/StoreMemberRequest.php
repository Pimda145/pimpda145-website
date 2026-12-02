<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\MemberLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * M2 / A-03 — Admin membuat akun anggota baru (F-04).
 * NBDTS dialokasikan otomatis oleh sistem; Admin tidak pernah mengisi
 * NBDTS, password, atau status akun lewat form ini.
 */
class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('member.create');
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'level_code' => ['required', 'string', 'in:'.implode(',', MemberLevel::query()->pluck('code')->all())],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'education_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'joined_at' => ['nullable', 'date', 'before_or_equal:today'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'guardian_contact' => ['nullable', 'string', 'max:255'],
            'confirm_duplicate' => ['nullable', 'boolean'],
        ];
    }

    /** Field profil untuk NbdtsAllocator (tanpa level_code). */
    public function profileData(): array
    {
        return collect($this->validated())
            ->except(['level_code', 'confirm_duplicate'])
            ->filter(fn ($value): bool => $value !== null && $value !== '')
            ->all();
    }

    public function messages(): array
    {
        return [
            'level_code.in' => 'Klasifikasi awal tidak dikenal.',
        ];
    }
}
