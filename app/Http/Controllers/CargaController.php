<?php

namespace App\Http\Controllers;

use App\Enums\Moneda;
use App\Enums\TipoMovimiento;
use App\Http\Requests\CambioDivisaRequest;
use App\Http\Requests\CobroRequest;
use App\Http\Requests\MovimientoRequest;
use App\Http\Requests\TransferenciaRequest;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Parametro;
use App\Models\ProyectoCliente;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Services\Ledger;
use Illuminate\Http\Request;

/** Carga Rápida mobile-first: movimiento simple + Transferir, Comprar USD y Cobrar y repartir. */
class CargaController extends Controller
{
    public function create(Request $request)
    {
        $pf = UnidadNegocio::porSlug(UnidadNegocio::PAMPAFLOW);
        $cuentas = Cuenta::activas()->conSaldo()->get();

        return view('carga.create', [
            'tab' => $request->query('tab', 'movimiento'),
            'unidades' => UnidadNegocio::activas()->get(),
            'categorias' => Categoria::activas()->get(['id', 'unidad_id', 'nombre', 'tipo_movimiento']),
            'cuentas' => $cuentas,
            'tipos' => TipoMovimiento::simples(),
            'pf' => $pf,
            'socios' => $pf ? Socio::where('unidad_id', $pf->id)->where('activo', true)->orderByDesc('es_titular')->get() : collect(),
            'proyectos' => ProyectoCliente::where('estado', 'activo')->orderBy('cliente')->get(),
            'tc' => Parametro::tc(),
            'ultima' => session('ultima_carga', []),
            'prefill' => $request->only(['monto', 'cuenta_origen_id', 'cuenta_destino_id', 'monto_origen', 'nota']),
            'cuentaPersonalDefault' => $cuentas->first(fn ($c) => $c->unidad?->slug === UnidadNegocio::PERSONAL && $c->moneda === Moneda::ARS)?->id,
        ]);
    }

    public function storeMovimiento(MovimientoRequest $request, Ledger $ledger)
    {
        $d = $request->validated();
        $grupo = $ledger->simple($d);
        session(['ultima_carga' => ['tipo' => $d['tipo'], 'unidad_id' => $d['unidad_id'], 'cuenta_id' => $d['cuenta_id'], 'categoria_id' => $d['categoria_id'] ?? null]]);

        return $this->listo('movimiento', 'Movimiento registrado: '.TipoMovimiento::from($d['tipo'])->label().' '.money($d['monto'], Cuenta::find($d['cuenta_id'])->moneda), $grupo);
    }

    public function storeTransferencia(TransferenciaRequest $request, Ledger $ledger)
    {
        $grupo = $ledger->transferir($request->validated());

        return $this->listo('transferencia', 'Transferencia registrada (par salida/entrada).', $grupo);
    }

    public function storeCambio(CambioDivisaRequest $request, Ledger $ledger)
    {
        $grupo = $ledger->cambiarDivisa($request->validated());

        return $this->listo('cambio', 'Cambio de divisa registrado.', $grupo);
    }

    public function storeCobro(CobroRequest $request, Ledger $ledger)
    {
        $grupo = $ledger->cobrarYRepartir($request->validated());

        return $this->listo('cobro', 'Cobro registrado y repartido entre socios.', $grupo);
    }

    private function listo(string $tab, string $mensaje, string $grupo)
    {
        return redirect()->route('carga.create', ['tab' => $tab])
            ->with('ok', $mensaje)
            ->with('grupo', $grupo);
    }
}
