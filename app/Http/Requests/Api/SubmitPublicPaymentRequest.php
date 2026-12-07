<?php

namespace App\Http\Requests\Api;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitPublicPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::in([
                PaymentMethod::Gcash->value,
                PaymentMethod::Maya->value,
                PaymentMethod::Bank->value,
            ])],
            'reference' => ['nullable', 'string', 'max:120'],
            'amount_centavos' => ['nullable', 'integer', 'min:1'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
