<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Tinjau jurnal (H21): approved / needs_revision / archived + alasan revisi. */
class JournalReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('journal.review');
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approved,needs_revision,archived'],
            'note' => ['nullable', 'string', 'max:2000', 'required_if:decision,needs_revision'],
        ];
    }
}
