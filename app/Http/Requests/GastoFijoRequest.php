<?php

namespace App\Http\Requests;

use App\Enums\Moneda;
use Illuminate\Validation\Rule;

class GastoFijoRequest extends BaseRequest
{
    protected array $numericos = ['monto_estimado'];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'unidad_id' => ['required', Rule::exists('unidades_negocio', 'id')],
            'categoria_id' => ['nullable', Rule::exists('categorias', 'id')->where('unidad_id', $this->input('unidad_id'))],
            'cuenta_id' => ['nullable', Rule::exists('cuentas', 'id')],
            'monto_estimado' => ['required', 'numeric', 'gte:0'],
            'moneda' => ['required', Rule::in(Moneda::valores())],
            'dia_vencimiento' => ['required', 'integer', 'between:1,31'],
            'activo' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['activo' => $this->boolean('activo')]);
    }

    public function messages(): array
    {
        return ['categoria_id.exists' => 'La categoría debe pertenecer a la unidad elegida.'];
    }
}
