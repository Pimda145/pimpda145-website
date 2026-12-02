<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FileAsset;
use App\Services\FileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduhan file via controller terotorisasi — Tahap 06.
 * File privat TIDAK pernah dapat diakses lewat URL publik yang mudah
 * ditebak; setiap unduhan diperiksa di backend (FileService::canDownload).
 */
class ApiFileController extends Controller
{
    public function __construct(
        private readonly FileService $files,
    ) {}

    public function download(Request $request, FileAsset $asset): StreamedResponse
    {
        if (! $this->files->canDownload($request->user(), $asset)) {
            abort(403, 'File ini tidak dapat diakses.');
        }

        if (! Storage::disk('private')->exists($asset->storage_key)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk('private')->download($asset->storage_key, $asset->original_name, [
            'Content-Type' => $asset->mime_type ?? 'application/octet-stream',
        ]);
    }
}
