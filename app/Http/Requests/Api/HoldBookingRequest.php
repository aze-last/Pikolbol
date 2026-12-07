<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class HoldBookingRequest extends FormRequest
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
            'start_at' => ['required', 'date'],
            'duration' => ['required', 'integer', 'min:15', 'max:480'],
            'preference' => ['nullable', 'in:any,indoor,outdoor'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'rentals' => ['nullable', 'array', 'max:20'],
            'rentals.*.code' => ['required', 'string', 'max:120'],
            'rentals.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
