<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CambioDivisaRequest extends BaseRequest
{
    protected array $numericos = ['monto_origen', 'monto_destino'];

    public function rules(): array
    {
        return [
            'cuenta_origen_id' => ['required', Rule::exists('cuentas', 'id')],
            'cuenta_destino_id' => ['required', 'different:cuenta_origen_id', Rule::exists('cuentas', 'id')],
            'unidad_id' => ['nullable', Rule::exists('unidades_negocio', 'id')],
            'monto_origen' => ['required', 'numeric', 'gt:0'],
            'monto_destino' => ['required', 'numeric', 'gt:0'],
            'fecha' => ['required', 'date'],
            'actualizar_tc' => ['boolean'],
            'nota' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['fecha' => $this->input('fecha') ?: now()->toDateString(), 'actualizar_tc' => $this->boolean('actualizar_tc')]);
    }
}
