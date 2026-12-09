<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class PagoDeudaRequest extends BaseRequest
{
    protected array $numericos = ['monto', 'monto_capital', 'tc'];

    public function rules(): array
    {
        return [
            'cuenta_id' => ['required', Rule::exists('cuentas', 'id')],
            'monto' => ['required', 'numeric', 'gt:0'],
            'monto_capital' => ['nullable', 'numeric', 'gte:0'],
            'cuenta_cuota' => ['boolean'],
            'fecha' => ['required', 'date'],
            'tc' => ['nullable', 'numeric', 'gt:0'],
            'nota' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['fecha' => $this->input('fecha') ?: now()->toDateString(), 'cuenta_cuota' => $this->boolean('cuenta_cuota')]);
    }
}
