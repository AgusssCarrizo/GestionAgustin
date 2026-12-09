<?php

namespace App\Http\Controllers;

use App\Enums\Balde;
use App\Http\Requests\ActivoRequest;
use App\Http\Requests\BaseRequest;
use App\Http\Requests\OperacionInversionRequest;
use App\Models\ActivoInversion;
use App\Models\Cuenta;
use App\Models\OperacionInversion;
use App\Models\Parametro;
use App\Services\Finanzas;
use App\Services\Ledger;
use Illuminate\Http\Request;

class InversionController extends Controller
{
    public function index(Finanzas $f)
    {
        $cuentas = Cuenta::activas()->conSaldo()->get();
        $cartera = $f->cartera();

        return view('inversiones.index', [
            'cartera' => $cartera,
            'meta' => $f->metaTerreno($cartera, $cuentas),
            'patrimonio' => $f->patrimonio($cuentas, $cartera),
            'cuentas' => $cuentas,
            'operaciones' => OperacionInversion::with(['activo', 'movimiento.cuenta'])->orderByDesc('fecha')->orderByDesc('id')->limit(30)->get(),
            'rentas' => OperacionInversion::where('tipo', 'renta_cupon')->with('activo')->get()
                ->sum(fn ($o) => $f->enUsd((float) $o->precio_unitario, $o->activo->moneda)),
            'realizado' => OperacionInversion::where('tipo', 'venta')->with('activo')->get()
                ->sum(fn ($o) => $f->enUsd((float) $o->resultado_realizado, $o->activo->moneda)),
            'baldes' => Balde::cases(),
            'tc' => Parametro::tc(),
        ]);
    }

    public function operar(OperacionInversionRequest $request, Ledger $ledger)
    {
        $d = $request->validated();
        $activo = ActivoInversion::findOrFail($d['activo_id']);
        $ledger->operarInversion($activo, $d);

        return back()->with('ok', 'Operación registrada sobre '.$activo->ticker.'.');
    }

    public function precios(Request $request)
    {
        abort_unless($request->user()->esAdmin(), 403);
        $precios = $request->validate(['precios' => ['required', 'array'], 'precios.*' => ['nullable', 'string', 'max:30']])['precios'];
        $n = 0;
        foreach ($precios as $id => $valor) {
            $valor = BaseRequest::normalizarNumero($valor);
            if ($valor === null || ! is_numeric($valor) || (float) $valor < 0) {
                continue;
            }
            $activo = ActivoInversion::find($id);
            if ($activo && (float) $activo->precio_mercado !== (float) $valor) {
                $activo->update(['precio_mercado' => $valor, 'precio_actualizado_at' => now()]);
                $n++;
            }
        }

        return back()->with('ok', "Precios de mercado actualizados ({$n}).");
    }

    public function storeActivo(ActivoRequest $request)
    {
        ActivoInversion::create($request->validated() + ['precio_actualizado_at' => now()]);

        return back()->with('ok', 'Activo agregado a la cartera.');
    }

    public function editActivo(ActivoInversion $activo)
    {
        return view('inversiones.activo-edit', ['activo' => $activo, 'baldes' => Balde::cases()]);
    }

    public function updateActivo(ActivoRequest $request, ActivoInversion $activo)
    {
        $activo->update($request->validated());

        return redirect()->route('inversiones.index')->with('ok', 'Activo actualizado.');
    }

    public function destroyActivo(ActivoInversion $activo)
    {
        if ($activo->operaciones()->exists()) {
            return back()->withErrors(['activo' => 'El activo tiene operaciones: desactivalo en lugar de eliminarlo, o anulá sus operaciones.']);
        }
        $activo->delete();

        return redirect()->route('inversiones.index')->with('ok', 'Activo eliminado.');
    }
}
