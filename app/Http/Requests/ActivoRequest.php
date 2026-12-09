<?php

namespace App\Http\Requests;

use App\Enums\Balde;
use App\Enums\Moneda;
use Illuminate\Validation\Rule;

class ActivoRequest extends BaseRequest
{
    protected array $numericos = ['precio_mercado'];

    public function rules(): array
    {
        $id = $this->route('activo')?->id;

        return [
            'ticker' => ['required', 'string', 'max:20', Rule::unique('activos_inversion', 'ticker')->ignore($id)],
            'nombre' => ['required', 'string', 'max:100'],
            'balde' => ['required', Rule::in(Balde::valores())],
            'moneda' => ['required', Rule::in(Moneda::valores())],
            'plataforma' => ['nullable', 'string', 'max:60'],
            'precio_mercado' => ['nullable', 'numeric', 'gte:0'],
            'activo' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['ticker' => strtoupper(trim((string) $this->input('ticker'))), 'activo' => $this->has('activo') ? $this->boolean('activo') : true]);
    }
}
