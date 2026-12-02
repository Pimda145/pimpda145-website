<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Verifikasi sertifikat (H13): verified / needs_revision / rejected + alasan. */
class CertificateVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('certificate.verify');
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:verified,needs_revision,rejected'],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:decision,needs_revision,rejected'],
        ];
    }
}
