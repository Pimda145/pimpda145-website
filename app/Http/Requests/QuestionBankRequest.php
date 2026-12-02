<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\QuestionBank;
use Illuminate\Foundation\Http\FormRequest;

/** Validasi bank soal (U17/U19). Kategori: Keislaman | Ketapaksucian. */
class QuestionBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('patch');

        return [
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'category' => [$isUpdate ? 'sometimes' : 'required', 'string', 'in:'.implode(',', QuestionBank::CATEGORIES)],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
