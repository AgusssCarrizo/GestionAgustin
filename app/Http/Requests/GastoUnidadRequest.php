<?php

namespace App\Http\Requests;

use App\Enums\TipoMovimiento;
use Illuminate\Validation\Rule;

/**
 * Gasto cargado desde la pantalla de una unidad (ej. PampaFlow): permite crear el rubro al vuelo
 * y marcarlo como servicio mensual (se crea la plantilla de gasto fijo).
 */
class GastoUnidadRequest extends MovimientoRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tipo' => ['required', Rule::in([TipoMovimiento::GastoFijo->value, TipoMovimiento::GastoVariable->value])],
            'rubro_nuevo' => ['nullable', 'string', 'max:80'],
            'mensual' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $rubro = trim((string) $this->input('rubro_nuevo'));
        $this->merge([
            'rubro_nuevo' => $rubro !== '' ? $rubro : null,
            'mensual' => $this->boolean('mensual'),
        ]);
        // Un servicio mensual es siempre un gasto fijo.
        if ($this->boolean('mensual')) {
            $this->merge(['tipo' => TipoMovimiento::GastoFijo->value]);
        }
        // Un rubro nuevo reemplaza al elegido en la lista.
        if ($rubro !== '') {
            $this->merge(['categoria_id' => null]);
        }
    }

    public function messages(): array
    {
        return ['tipo.in' => 'Elegí si es un servicio / gasto fijo o un gasto variable.'];
    }
}
