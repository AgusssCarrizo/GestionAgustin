<?php

namespace App\Http\Requests;

use App\Enums\TipoMovimiento;
use Illuminate\Validation\Rule;

class CategoriaRequest extends BaseRequest
{
    public function rules(): array
    {
        $id = $this->route('categoria')?->id;

        return [
            'unidad_id' => ['required', Rule::exists('unidades_negocio', 'id')],
            'nombre' => ['required', 'string', 'max:80',
                Rule::unique('categorias', 'nombre')->ignore($id)
                    ->where('unidad_id', $this->input('unidad_id'))
                    ->where('tipo_movimiento', $this->input('tipo_movimiento'))],
            'tipo_movimiento' => ['required', Rule::in(TipoMovimiento::valores())],
            'activa' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['activa' => $this->boolean('activa')]);
    }
}
