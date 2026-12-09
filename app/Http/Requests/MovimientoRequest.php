<?php

namespace App\Http\Requests;

use App\Enums\TipoMovimiento;
use App\Models\Categoria;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MovimientoRequest extends BaseRequest
{
    protected array $numericos = ['monto', 'tc'];

    public function rules(): array
    {
        return [
            'monto' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'tipo' => ['required', Rule::in(array_map(fn ($t) => $t->value, TipoMovimiento::simples()))],
            'unidad_id' => ['required', Rule::exists('unidades_negocio', 'id')->where('activa', true)],
            'categoria_id' => ['nullable', Rule::exists('categorias', 'id')],
            'cuenta_id' => ['required', Rule::exists('cuentas', 'id')->where('activa', true)],
            'fecha' => ['required', 'date'],
            'nota' => ['nullable', 'string', 'max:255'],
            'es_facturado' => ['boolean'],
            'tc' => ['nullable', 'numeric', 'gt:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge([
            'fecha' => $this->input('fecha') ?: now()->toDateString(),
            'es_facturado' => $this->boolean('es_facturado'),
        ]);
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->filled('categoria_id') && ! $v->errors()->has('categoria_id')) {
                $cat = Categoria::find($this->input('categoria_id'));
                if ($cat && (int) $cat->unidad_id !== (int) $this->input('unidad_id')) {
                    $v->errors()->add('categoria_id', 'La categoría no pertenece a la unidad elegida.');
                }
                if ($cat && $cat->tipo_movimiento->value !== $this->input('tipo')) {
                    $v->errors()->add('categoria_id', 'La categoría corresponde a otro tipo de movimiento ('.$cat->tipo_movimiento->label().').');
                }
            }
        }];
    }
}
