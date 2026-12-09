<?php

namespace App\Http\Controllers;

use App\Models\Deuda;
use App\Models\Movimiento;
use App\Models\Parametro;
use App\Services\Finanzas;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Finanzas $f)
    {
        $periodo = Finanzas::periodoValido($request->query('periodo'));
        $cuentas = $f->cuentasConSaldo();
        $cartera = $f->cartera();

        return view('dashboard', [
            'periodo' => $periodo,
            'tc' => Parametro::tc(),
            'cuentas' => $cuentas,
            'totales' => $f->totalesCuentas($cuentas),
            'er' => $f->estadoResultados($periodo),
            'semaforo' => $f->semaforo($periodo),
            'cascada' => $f->cascada($periodo),
            'meta' => $f->metaTerreno($cartera, $cuentas),
            'patrimonio' => $f->patrimonio($cuentas, $cartera),
            'deudas' => Deuda::where('saldo_pendiente', '>', 0)->orderBy('dia_vencimiento')->get(),
            'pendienteSocios' => $f->pendienteSocios(),
            'ultimos' => Movimiento::with(['unidad', 'cuenta', 'categoria'])->latest('id')->limit(8)->get(),
            'detalleUnidad' => $request->query('detalle'),
        ]);
    }
}
