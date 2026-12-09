<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class PagoVencimientoRequest extends BaseRequest
{
    protected array $numericos = ['monto'];

    public function rules(): array
    {
        return [
            'cuenta_id' => ['required', Rule::exists('cuentas', 'id')],
            'monto' => ['required', 'numeric', 'gt:0'],
            'fecha' => ['required', 'date'],
            'nota' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['fecha' => $this->input('fecha') ?: now()->toDateString()]);
    }
}
