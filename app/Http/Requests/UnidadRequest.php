<?php

namespace App\Http\Requests;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UnidadRequest extends BaseRequest
{
    public function rules(): array
    {
        $id = $this->route('unidad')?->id;

        return [
            'nombre' => ['required', 'string', 'max:60', Rule::unique('unidades_negocio', 'nombre')->ignore($id)],
            'slug' => ['required', 'string', 'max:60', Rule::unique('unidades_negocio', 'slug')->ignore($id)],
            'es_empresa' => ['boolean'],
            'color' => ['required', Rule::in(['slate', 'amber', 'emerald', 'sky', 'violet', 'rose', 'teal', 'orange', 'indigo'])],
            'orden' => ['nullable', 'integer', 'min:0', 'max:999'],
            'activa' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->route('unidad')?->slug ?? Str::slug((string) $this->input('nombre')),
            'es_empresa' => $this->boolean('es_empresa'),
            'activa' => $this->boolean('activa'),
            'orden' => $this->input('orden') ?: 0,
        ]);
    }
}
