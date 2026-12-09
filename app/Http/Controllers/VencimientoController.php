<?php

namespace App\Http\Controllers;

use App\Http\Requests\PagoVencimientoRequest;
use App\Models\Cuenta;
use App\Models\PagoFijoMes;
use App\Services\Finanzas;
use App\Services\Ledger;
use Illuminate\Http\Request;

class VencimientoController extends Controller
{
    public function index(Request $request, Finanzas $f)
    {
        $periodo = Finanzas::periodoValido($request->query('periodo'));
        $sem = $f->semaforo($periodo);

        return view('vencimientos.index', [
            'periodo' => $periodo,
            'items' => $sem['items'],
            'semaforo' => $sem,
            'cuentas' => Cuenta::activas()->conSaldo()->get(),
        ]);
    }

    public function pagar(PagoVencimientoRequest $request, PagoFijoMes $pago, Ledger $ledger)
    {
        $ledger->pagarVencimiento($pago, $request->validated());

        return back()->with('ok', 'Pagado: '.$pago->gastoFijo->nombre.' por '.money($request->input('monto'), Cuenta::find($request->input('cuenta_id'))->moneda).'.');
    }
}
