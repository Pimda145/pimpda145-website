<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi unggah bukti pembayaran manual (U13). */
class PaymentSubmitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0'],
            'method' => ['required', 'string', 'in:'.implode(',', Payment::METHODS)],
            'payer_name' => ['nullable', 'string', 'max:255'],
            'transfer_date' => ['nullable', 'date', 'before_or_equal:today'],
            'transfer_reference' => ['nullable', 'string', 'max:255'],
            'proof' => [
                Rule::requiredIf(fn (): bool => (float) $this->input('amount', 0) > 0),
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:10240',
            ],
        ];
    }
}
