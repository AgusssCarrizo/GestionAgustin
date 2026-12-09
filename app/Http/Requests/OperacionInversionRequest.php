<?php

namespace App\Http\Requests;

use App\Enums\TipoOperacion;
use Illuminate\Validation\Rule;

class OperacionInversionRequest extends BaseRequest
{
    protected array $numericos = ['cantidad', 'precio_unitario', 'comision', 'monto', 'precio_mercado'];

    public function rules(): array
    {
        $renta = $this->input('tipo') === TipoOperacion::RentaCupon->value;

        return [
            'activo_id' => ['required', Rule::exists('activos_inversion', 'id')],
            'tipo' => ['required', Rule::in(TipoOperacion::valores())],
            'cuenta_id' => ['required', Rule::exists('cuentas', 'id')],
            'cantidad' => [$renta ? 'nullable' : 'required', 'numeric', $renta ? 'gte:0' : 'gt:0'],
            'precio_unitario' => [$renta ? 'nullable' : 'required', 'numeric', $renta ? 'gte:0' : 'gt:0'],
            'comision' => ['nullable', 'numeric', 'gte:0'],
            'monto' => [$renta ? 'required' : 'nullable', 'numeric', 'gt:0'],
            'precio_mercado' => ['nullable', 'numeric', 'gt:0'],
            'fecha' => ['required', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['fecha' => $this->input('fecha') ?: now()->toDateString()]);
    }

    public function attributes(): array
    {
        return parent::attributes() + ['cantidad' => 'cantidad', 'comision' => 'comisión'];
    }
}
