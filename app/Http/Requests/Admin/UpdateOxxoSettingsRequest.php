<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidClabe;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOxxoSettingsRequest extends FormRequest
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
            'oxxo_clabe' => ['required', 'string', new ValidClabe],
            'oxxo_holder' => ['required', 'string', 'max:120'],
            'oxxo_bank' => ['required', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'oxxo_clabe.required' => 'Captura la CLABE que recibirá los depósitos OXXO.',
            'oxxo_holder.required' => 'Indica el titular de la cuenta OXXO.',
            'oxxo_bank.required' => 'Indica el banco de la cuenta OXXO.',
        ];
    }
}
