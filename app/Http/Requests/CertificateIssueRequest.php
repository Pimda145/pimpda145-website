<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Certificate;
use App\Services\FileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Terbitkan sertifikat atas nama anggota (H14). Sertifikat UKT ditolak di service sampai Tahap 08. */
class CertificateIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('certificate.issue');
    }

    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'certificate_type' => ['required', 'string', 'in:'.implode(',', Certificate::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'issuer' => ['nullable', 'string', 'max:255'],
            'issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'file' => [
                'nullable', 'file',
                'max:'.FileService::MAX_DOCUMENT_KB,
                'mimes:'.implode(',', FileService::DOCUMENT_EXTENSIONS),
            ],
        ];
    }
}
