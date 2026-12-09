<?php

namespace App\Http\Requests;

use App\Enums\Moneda;
use Illuminate\Validation\Rule;

class DeudaRequest extends BaseRequest
{
    protected array $numericos = ['capital_inicial', 'tasa_anual'];

    public function rules(): array
    {
        return [
            'acreedor' => ['required', 'string', 'max:100'],
            'unidad_id' => ['required', Rule::exists('unidades_negocio', 'id')],
            'moneda' => ['required', Rule::in(Moneda::valores())],
            'capital_inicial' => ['required', 'numeric', 'gt:0'],
            'cuotas_totales' => ['required', 'integer', 'min:1', 'max:600'],
            'dia_vencimiento' => ['nullable', 'integer', 'between:1,31'],
            'tasa_anual' => ['nullable', 'numeric', 'gte:0', 'max:9999'],
            'cuenta_id' => ['nullable', Rule::exists('cuentas', 'id')],
            'nota' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
