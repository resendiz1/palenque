<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ticket' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ticket.required' => 'Adjunta la foto o PDF de tu comprobante de depósito.',
            'ticket.mimes' => 'El comprobante debe ser una imagen JPG/PNG o un PDF.',
            'ticket.max' => 'El comprobante no debe superar los 5 MB.',
        ];
    }
}
