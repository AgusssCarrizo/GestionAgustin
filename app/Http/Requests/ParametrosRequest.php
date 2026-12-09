<?php

namespace App\Http\Requests;

class ParametrosRequest extends BaseRequest
{
    protected array $numericos = ['tc_referencia', 'meta_terreno_usd', 'reserva_kangoo_mensual', 'fondo_emergencia_meses', 'tasa_deuda_cara'];

    public function rules(): array
    {
        return [
            'tc_referencia' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'meta_terreno_usd' => ['sometimes', 'required', 'numeric', 'gte:0'],
            'reserva_kangoo_mensual' => ['sometimes', 'required', 'numeric', 'gte:0'],
            'fondo_emergencia_meses' => ['sometimes', 'required', 'numeric', 'between:0,24'],
            'tasa_deuda_cara' => ['sometimes', 'required', 'numeric', 'gte:0'],
            'anio_fase_terreno' => ['sometimes', 'required', 'integer', 'between:2020,2100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tc_referencia' => 'tipo de cambio de referencia',
            'meta_terreno_usd' => 'meta del terreno',
            'reserva_kangoo_mensual' => 'reserva mensual Kangoo',
            'fondo_emergencia_meses' => 'meses de fondo de emergencia',
            'tasa_deuda_cara' => 'tasa de deuda cara',
            'anio_fase_terreno' => 'año fase terreno',
        ];
    }
}
