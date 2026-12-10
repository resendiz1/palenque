<?php

namespace App\Http\Requests;

use App\Rules\ValidCardExpiry;
use App\Rules\ValidCardNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepositRequest extends FormRequest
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
        $isCard = $this->input('method') === 'tarjeta';

        return [
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', Rule::in(['tarjeta', 'oxxo'])],
            'holder' => [$isCard ? 'required' : 'nullable', 'string', 'max:120'],
            'card_number' => [$isCard ? 'required' : 'nullable', 'string', new ValidCardNumber],
            'card_expiry' => [$isCard ? 'required' : 'nullable', 'string', new ValidCardExpiry],
            'card_cvv' => [$isCard ? 'required' : 'nullable', 'digits_between:3,4'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'holder.required' => 'Indica el nombre del titular de la tarjeta.',
            'card_number.required' => 'Captura el número de la tarjeta.',
            'card_expiry.required' => 'Captura el vencimiento de la tarjeta.',
            'card_cvv.required' => 'Captura el código de seguridad de la tarjeta.',
            'method.in' => 'Selecciona un método de ingreso válido.',
        ];
    }
}
