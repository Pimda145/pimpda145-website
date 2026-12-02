<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Certificate;
use App\Services\FileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah sertifikat (H10, H12): anggota mengunggah sertifikat sendiri. */
class CertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('certificate.submit.own');
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'certificate_type' => [$required, 'string', 'in:'.implode(',', Certificate::TYPES)],
            'title' => [$required, 'string', 'max:255'],
            'issuer' => ['nullable', 'string', 'max:255'],
            'issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            // Nomor hanya diisi bila ada dari penerbit; format menunggu U-017.
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'file' => [
                'nullable', 'file',
                'max:'.FileService::MAX_DOCUMENT_KB,
                'mimes:'.implode(',', FileService::DOCUMENT_EXTENSIONS),
            ],
        ];
    }
}
