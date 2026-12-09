<?php

use App\Enums\Moneda;
use Carbon\Carbon;

if (! function_exists('num')) {
    function num(float|int|string|null $v, int $dec = 2): string
    {
        return number_format((float) $v, $dec, ',', '.');
    }
}

if (! function_exists('money')) {
    /** Formato es-AR: $ 1.234,56 / US$ 1.234,56 */
    function money(float|int|string|null $v, Moneda|string|null $moneda = 'ARS', int $dec = 2): string
    {
        $m = $moneda instanceof Moneda ? $moneda->value : ($moneda ?: 'ARS');
        $v = (float) $v;
        $simbolo = $m === 'USD' ? 'US$' : '$';

        return ($v < 0 ? '−' : '').$simbolo.' '.number_format(abs($v), $dec, ',', '.');
    }
}

if (! function_exists('color_signo')) {
    function color_signo(float|int|string|null $v): string
    {
        $v = (float) $v;

        return $v > 0.004 ? 'text-emerald-700' : ($v < -0.004 ? 'text-rose-700' : 'text-slate-500');
    }
}

if (! function_exists('periodo_label')) {
    function periodo_label(string $periodo): string
    {
        $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        [$a, $m] = explode('-', $periodo);

        return $meses[(int) $m].' '.$a;
    }
}

if (! function_exists('periodo_mover')) {
    function periodo_mover(string $periodo, int $meses): string
    {
        return Carbon::createFromFormat('Y-m-d', $periodo.'-01')->addMonthsNoOverflow($meses)->format('Y-m');
    }
}
