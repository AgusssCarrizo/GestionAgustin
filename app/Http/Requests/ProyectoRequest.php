<?php

namespace App\Http\Requests;

use App\Enums\Moneda;
use Illuminate\Validation\Rule;

class ProyectoRequest extends BaseRequest
{
    protected array $numericos = ['monto_total'];

    public function rules(): array
    {
        return [
            'cliente' => ['required', 'string', 'max:100'],
            'proyecto' => ['required', 'string', 'max:150'],
            'moneda' => ['required', Rule::in(Moneda::valores())],
            'monto_total' => ['required', 'numeric', 'gte:0'],
            'estado' => ['required', Rule::in(['activo', 'finalizado'])],
        ];
    }
}
