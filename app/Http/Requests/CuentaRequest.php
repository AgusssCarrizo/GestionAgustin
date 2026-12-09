<?php

namespace App\Http\Requests;

use App\Enums\Moneda;
use App\Enums\RolCuenta;
use Illuminate\Validation\Rule;

class CuentaRequest extends BaseRequest
{
    protected array $numericos = ['saldo_inicial'];

    public function rules(): array
    {
        $id = $this->route('cuenta')?->id;

        return [
            'nombre' => ['required', 'string', 'max:60', Rule::unique('cuentas', 'nombre')->ignore($id)],
            'moneda' => ['required', Rule::in(Moneda::valores())],
            'saldo_inicial' => ['required', 'numeric'],
            'unidad_id' => ['nullable', Rule::exists('unidades_negocio', 'id')],
            'rol' => ['required', Rule::in(RolCuenta::valores())],
            'computa_excedente' => ['boolean'],
            'computa_meta' => ['boolean'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:999'],
            'activa' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge([
            'computa_excedente' => $this->boolean('computa_excedente'),
            'computa_meta' => $this->boolean('computa_meta'),
            'activa' => $this->boolean('activa'),
            'saldo_inicial' => $this->input('saldo_inicial') ?? 0,
            'orden' => $this->input('orden') ?: 0,
        ]);
    }
}
