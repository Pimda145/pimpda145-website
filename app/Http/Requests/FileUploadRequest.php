<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\FileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Upload file (materi/galeri): validasi jenis + ukuran di request
 * (juga ditegakkan ulang di FileService dari isi file).
 */
class FileUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('content.create') || Gate::allows('gallery.manage');
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:'.FileService::MAX_VIDEO_KB,
                'mimes:'.implode(',', array_unique(array_merge(FileService::DOCUMENT_EXTENSIONS, FileService::VIDEO_EXTENSIONS))),
            ],
            'visibility' => ['nullable', 'string', 'in:public,private'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
        ];
    }
}
