<?php

namespace App\Http\Requests;

use App\Enums\Moneda;
use Illuminate\Validation\Rule;

class SocioRequest extends BaseRequest
{
    protected array $numericos = ['porcentaje_default'];

    public function rules(): array
    {
        return [
            'unidad_id' => ['required', Rule::exists('unidades_negocio', 'id')],
            'nombre' => ['required', 'string', 'max:80'],
            'porcentaje_default' => ['required', 'numeric', 'between:0,100'],
            'es_titular' => ['boolean'],
            'moneda' => ['required', Rule::in(Moneda::valores())],
            'activo' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['es_titular' => $this->boolean('es_titular'), 'activo' => $this->boolean('activo')]);
    }
}
