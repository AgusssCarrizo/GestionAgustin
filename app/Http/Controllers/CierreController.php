<?php

namespace App\Http\Controllers;

use App\Enums\RolCuenta;
use App\Models\CierreMensual;
use App\Models\Cuenta;
use App\Services\Finanzas;
use Illuminate\Http\Request;

/** Regla 3: cascada de cierre mensual. */
class CierreController extends Controller
{
    public function index(Request $request, Finanzas $f)
    {
        $periodo = Finanzas::periodoValido($request->query('periodo'));

        return view('cierre.index', [
            'periodo' => $periodo,
            'c' => $f->cascada($periodo),
            'er' => $f->estadoResultados($periodo),
            'cierre' => CierreMensual::where('periodo', $periodo)->first(),
            'historial' => CierreMensual::orderByDesc('periodo')->limit(12)->get(),
            'cuentaKangoo' => Cuenta::where('rol', RolCuenta::ReservaKangoo)->where('activa', true)->first(),
            'cuentaFondo' => Cuenta::where('rol', RolCuenta::FondoEmergencia)->where('activa', true)->first(),
        ]);
    }

    public function store(Request $request, Finanzas $f)
    {
        $periodo = Finanzas::periodoValido($request->input('periodo'));
        $c = $f->cascada($periodo);
        $er = collect($f->estadoResultados($periodo))->mapWithKeys(fn ($r) => [$r['unidad']->nombre => [
            'resultado_operativo' => $r['resultado_operativo'],
            'flujo_neto' => $r['flujo_neto'],
            'extra' => $r['extra'],
        ]])->all();

        CierreMensual::updateOrCreate(['periodo' => $periodo], [
            'datos' => ['cascada' => $c, 'estado_resultados' => $er, 'nota' => $request->input('nota')],
            'user_id' => $request->user()->id,
        ]);

        return back()->with('ok', 'Cierre de '.periodo_label($periodo).' guardado.');
    }
}
