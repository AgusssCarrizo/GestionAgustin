<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseRequest extends FormRequest
{
    /** Campos numéricos que aceptan formato argentino (1.234,56) además de 1234.56. */
    protected array $numericos = [];

    public function authorize(): bool
    {
        return (bool) $this->user()?->esAdmin();
    }

    protected function prepareForValidation(): void
    {
        $norm = [];
        foreach ($this->numericos as $campo) {
            if (str_contains($campo, '.*')) {
                $raiz = strstr($campo, '.*', true);
                $valores = $this->input($raiz);
                if (is_array($valores)) {
                    $norm[$raiz] = array_map([self::class, 'normalizarNumero'], $valores);
                }

                continue;
            }
            if ($this->has($campo)) {
                $norm[$campo] = self::normalizarNumero($this->input($campo));
            }
        }
        $this->merge($norm);
    }

    public static function normalizarNumero(mixed $v): mixed
    {
        if (! is_string($v)) {
            return $v;
        }
        $v = trim(str_replace(['$', 'US', ' ', "\u{00A0}"], '', $v));
        if ($v === '') {
            return null;
        }
        if (str_contains($v, ',')) {
            // Formato AR: el punto es separador de miles y la coma decimal.
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        } elseif (substr_count($v, '.') > 1 || preg_match('/^-?[1-9]\d{0,2}(\.\d{3})+$/', $v)) {
            // "1.500" o "1.500.000": separador de miles (convención argentina). Para decimales usar coma.
            $v = str_replace('.', '', $v);
        }

        return $v;
    }

    public function attributes(): array
    {
        return [
            'monto' => 'monto',
            'cuenta_id' => 'cuenta',
            'unidad_id' => 'unidad',
            'categoria_id' => 'categoría',
            'cuenta_origen_id' => 'cuenta origen',
            'cuenta_destino_id' => 'cuenta destino',
            'monto_origen' => 'monto que sale',
            'monto_destino' => 'monto que entra',
            'tc' => 'tipo de cambio',
            'precio_unitario' => 'precio unitario',
            'dia_vencimiento' => 'día de vencimiento',
            'monto_estimado' => 'monto estimado',
            'capital_inicial' => 'capital inicial',
            'cuotas_totales' => 'cuotas totales',
        ];
    }
}
