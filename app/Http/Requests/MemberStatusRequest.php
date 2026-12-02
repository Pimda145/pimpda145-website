<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * M5/M6/M7 — aksi status akun anggota (suspend/activate/archive).
 * Otorisasi diperiksa di controller/policy; request ini hanya memvalidasi
 * alasan (wajib, diaudit).
 */
class MemberStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
