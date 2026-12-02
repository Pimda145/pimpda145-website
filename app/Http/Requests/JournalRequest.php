<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\FileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Buat/ubah jurnal (H17, H19): Kader/Pendekar menulis jurnal/penelitian. */
class JournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('journal.submit');
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch') ? 'sometimes' : 'required';

        return [
            'title' => [$required, 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'abstract' => ['nullable', 'string', 'max:5000'],
            'body' => ['nullable', 'string', 'max:50000'],
            'references_text' => ['nullable', 'string', 'max:10000'],
            'publication_date' => ['nullable', 'date', 'before_or_equal:today'],
            'co_author_ids' => ['nullable', 'array'],
            'co_author_ids.*' => ['integer', 'exists:accounts,id'],
            'file' => [
                'nullable', 'file',
                'max:'.FileService::MAX_DOCUMENT_KB,
                'mimes:'.implode(',', FileService::DOCUMENT_EXTENSIONS),
            ],
        ];
    }
}
