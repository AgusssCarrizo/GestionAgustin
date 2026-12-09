<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CobroRequest extends BaseRequest
{
    protected array $numericos = ['monto', 'tc', 'porcentajes.*'];

    public function rules(): array
    {
        return [
            'cuenta_id' => ['required', Rule::exists('cuentas', 'id')],
            'cuenta_personal_id' => ['required', Rule::exists('cuentas', 'id')],
            'monto' => ['required', 'numeric', 'gt:0'],
            'proyecto_id' => ['nullable', Rule::exists('proyectos_clientes', 'id')],
            'categoria_id' => ['nullable', Rule::exists('categorias', 'id')],
            'porcentajes' => ['nullable', 'array'],
            'porcentajes.*' => ['nullable', 'numeric', 'between:0,100'],
            'fecha' => ['required', 'date'],
            'es_facturado' => ['boolean'],
            'tc' => ['nullable', 'numeric', 'gt:0'],
            'nota' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['fecha' => $this->input('fecha') ?: now()->toDateString(), 'es_facturado' => $this->boolean('es_facturado')]);
    }
}
