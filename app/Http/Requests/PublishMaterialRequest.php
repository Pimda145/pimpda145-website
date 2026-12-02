<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Terbitkan materi (C3): pengelola konten dengan izin terbit. */
class PublishMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('content.publish');
    }

    public function rules(): array
    {
        return [
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:published_at'],
        ];
    }
}
