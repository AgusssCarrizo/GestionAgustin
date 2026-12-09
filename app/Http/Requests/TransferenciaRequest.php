<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class TransferenciaRequest extends BaseRequest
{
    protected array $numericos = ['monto'];

    public function rules(): array
    {
        return [
            'cuenta_origen_id' => ['required', Rule::exists('cuentas', 'id')],
            'cuenta_destino_id' => ['required', 'different:cuenta_origen_id', Rule::exists('cuentas', 'id')],
            'unidad_origen_id' => ['nullable', Rule::exists('unidades_negocio', 'id')],
            'unidad_destino_id' => ['nullable', Rule::exists('unidades_negocio', 'id')],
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
