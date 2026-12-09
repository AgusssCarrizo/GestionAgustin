<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeudaRequest;
use App\Http\Requests\PagoDeudaRequest;
use App\Models\Cuenta;
use App\Models\Deuda;
use App\Models\Parametro;
use App\Models\UnidadNegocio;
use App\Services\Ledger;

class DeudaController extends Controller
{
    public function index()
    {
        $deudas = Deuda::with(['unidad', 'cuenta', 'pagos.movimiento.cuenta'])->get()
            ->sortBy([fn ($a, $b) => $a->estaCancelada() <=> $b->estaCancelada(), fn ($a, $b) => (float) $b->tasa_anual <=> (float) $a->tasa_anual]);
        $tc = Parametro::tc();
        $total = $deudas->sum(fn ($d) => $d->moneda->value === 'USD' ? (float) $d->saldo_pendiente * $tc : (float) $d->saldo_pendiente);
        $inicial = $deudas->sum(fn ($d) => $d->moneda->value === 'USD' ? (float) $d->capital_inicial * $tc : (float) $d->capital_inicial);

        return view('deudas.index', [
            'deudas' => $deudas,
            'totalPendienteArs' => $total,
            'totalInicialArs' => $inicial,
            'cuentas' => Cuenta::activas()->conSaldo()->get(),
            'unidades' => UnidadNegocio::activas()->get(),
            'tc' => $tc,
        ]);
    }

    public function store(DeudaRequest $request)
    {
        $d = $request->validated();
        Deuda::create($d + ['saldo_pendiente' => $d['capital_inicial'], 'cuotas_pagas' => 0]);

        return back()->with('ok', 'Deuda agregada.');
    }

    public function edit(Deuda $deuda)
    {
        return view('deudas.edit', [
            'deuda' => $deuda,
            'cuentas' => Cuenta::activas()->get(),
            'unidades' => UnidadNegocio::activas()->get(),
        ]);
    }

    public function update(DeudaRequest $request, Deuda $deuda)
    {
        $deuda->update($request->validated());
        $deuda->recalcular();

        return redirect()->route('deudas.index')->with('ok', 'Deuda actualizada.');
    }

    public function destroy(Deuda $deuda)
    {
        if ($deuda->pagos()->exists()) {
            return back()->withErrors(['deuda' => 'La deuda tiene pagos registrados: anulá los pagos primero desde Movimientos.']);
        }
        $deuda->delete();

        return redirect()->route('deudas.index')->with('ok', 'Deuda eliminada.');
    }

    public function pagar(PagoDeudaRequest $request, Deuda $deuda, Ledger $ledger)
    {
        $ledger->pagarDeuda($deuda, $request->validated());

        return back()->with('ok', 'Pago registrado a '.$deuda->acreedor.'.');
    }
}
