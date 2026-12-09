<?php

namespace App\Http\Controllers;

use App\Enums\Moneda;
use App\Enums\TipoMovimiento as T;
use App\Http\Requests\GastoUnidadRequest;
use App\Http\Requests\ProyectoRequest;
use App\Http\Requests\SocioRequest;
use App\Http\Requests\TransferenciaSocioRequest;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\GastoFijo;
use App\Models\Movimiento;
use App\Models\PagoFijoMes;
use App\Models\ProyectoCliente;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Services\Finanzas;
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** PampaFlow: cuenta corriente de socios, proyectos / clientes y gastos (servicios, etc.). */
class PampaFlowController extends Controller
{
    public function index(Request $request, Finanzas $f)
    {
        $pf = $this->unidad();
        $periodo = Finanzas::periodoValido($request->query('periodo'));
        $cuentas = Cuenta::activas()->conSaldo()->where('unidad_id', $pf->id)->get();

        return view('pampaflow.index', [
            'pf' => $pf,
            'periodo' => $periodo,
            'socios' => Socio::where('unidad_id', $pf->id)->orderByDesc('es_titular')->orderBy('nombre')->get(),
            'proyectos' => ProyectoCliente::where('unidad_id', $pf->id)->orderBy('estado')->orderBy('cliente')->get(),
            'cuentas' => $cuentas,
            'todasLasCuentas' => Cuenta::activas()->conSaldo()->get(),
            'monedas' => Moneda::cases(),
            'categoriasGasto' => Categoria::activas()->where('unidad_id', $pf->id)
                ->whereIn('tipo_movimiento', [T::GastoFijo->value, T::GastoVariable->value])
                ->get(['id', 'unidad_id', 'nombre', 'tipo_movimiento']),
            'gastos' => Movimiento::with(['cuenta', 'categoria'])->where('unidad_id', $pf->id)
                ->whereIn('tipo', [T::GastoFijo->value, T::GastoVariable->value])
                ->delPeriodo($periodo)->orderByDesc('fecha')->orderByDesc('id')->get(),
            'servicios' => $f->vencimientos($periodo)->filter(fn ($p) => (int) $p->gastoFijo->unidad_id === $pf->id)->values(),
        ]);
    }

    /**
     * Gasto de PampaFlow. Con «mensual» queda como servicio recurrente: se crea (o reutiliza) la plantilla
     * de gasto fijo y se marca pagado el vencimiento del mes, así aparece todos los meses en Vencimientos.
     */
    public function storeGasto(GastoUnidadRequest $request, Ledger $ledger, Finanzas $f)
    {
        $pf = $this->unidad();
        $d = $request->validated();
        abort_unless((int) $d['unidad_id'] === $pf->id, 422, 'El gasto no es de PampaFlow.');
        $tipo = T::from($d['tipo']);

        $grupo = DB::transaction(function () use ($d, $pf, $tipo, $ledger, $f) {
            if ($d['rubro_nuevo']) {
                $cat = Categoria::firstOrCreate(
                    ['unidad_id' => $pf->id, 'nombre' => $d['rubro_nuevo'], 'tipo_movimiento' => $tipo->value],
                    ['activa' => true],
                );
                if (! $cat->activa) {
                    $cat->update(['activa' => true]);
                }
                $d['categoria_id'] = $cat->id;
            }
            if (! $d['mensual']) {
                return $ledger->simple($d);
            }

            $cuenta = Cuenta::findOrFail($d['cuenta_id']);
            $periodo = substr($d['fecha'], 0, 7);
            $plantilla = ($d['categoria_id'] ?? null)
                ? GastoFijo::where('unidad_id', $pf->id)->where('categoria_id', $d['categoria_id'])->where('activo', true)->first()
                : null;
            $plantilla ??= GastoFijo::create([
                'nombre' => ($d['categoria_id'] ?? null) ? Categoria::find($d['categoria_id'])->nombre : ($d['nota'] ?: 'Servicio PampaFlow'),
                'unidad_id' => $pf->id,
                'categoria_id' => $d['categoria_id'] ?? null,
                'cuenta_id' => $cuenta->id,
                'moneda' => $cuenta->moneda,
                'monto_estimado' => $d['monto'],
                'dia_vencimiento' => (int) substr($d['fecha'], 8, 2),
                'activo' => true,
            ]);
            $f->generarVencimientos($periodo);
            $pago = PagoFijoMes::where('gasto_fijo_id', $plantilla->id)->where('periodo', $periodo)->first();

            return ($pago && ! $pago->estaPagado()) ? $ledger->pagarVencimiento($pago, $d) : $ledger->simple($d);
        });

        $msg = $tipo->label().' de PampaFlow registrado: '.money($d['monto'], Cuenta::find($d['cuenta_id'])->moneda);
        if ($d['mensual']) {
            $msg .= '. Queda como servicio mensual en Vencimientos.';
        }

        return redirect()->route('pampaflow.index', ['periodo' => substr($d['fecha'], 0, 7)])
            ->withFragment('gastos')
            ->with('ok', $msg)
            ->with('grupo', $grupo);
    }

    private function unidad(): UnidadNegocio
    {
        $pf = UnidadNegocio::porSlug(UnidadNegocio::PAMPAFLOW);
        abort_unless($pf, 404, 'No existe la unidad PampaFlow.');

        return $pf;
    }

    public function storeSocio(SocioRequest $request)
    {
        Socio::create($request->validated());

        return back()->with('ok', 'Socio agregado.');
    }

    public function editSocio(Socio $socio)
    {
        return view('pampaflow.socio-edit', ['socio' => $socio, 'unidades' => UnidadNegocio::activas()->get()]);
    }

    public function updateSocio(SocioRequest $request, Socio $socio)
    {
        $socio->update($request->validated());

        return redirect()->route('pampaflow.index')->with('ok', 'Socio actualizado.');
    }

    public function transferenciaSocio(TransferenciaSocioRequest $request, Socio $socio, Ledger $ledger)
    {
        $ledger->registrarTransferenciaSocio($socio, (float) $request->validated()['monto']);

        return back()->with('ok', 'Transferencia a '.$socio->nombre.' registrada: baja su saldo pendiente.');
    }

    public function storeProyecto(ProyectoRequest $request)
    {
        ProyectoCliente::create($request->validated() + ['unidad_id' => UnidadNegocio::idPorSlug(UnidadNegocio::PAMPAFLOW)]);

        return back()->with('ok', 'Proyecto agregado.');
    }

    public function editProyecto(ProyectoCliente $proyecto)
    {
        return view('pampaflow.proyecto-edit', ['proyecto' => $proyecto->load('movimientos.cuenta')]);
    }

    public function updateProyecto(ProyectoRequest $request, ProyectoCliente $proyecto)
    {
        $proyecto->update($request->validated());

        return redirect()->route('pampaflow.index')->with('ok', 'Proyecto actualizado.');
    }

    public function destroyProyecto(ProyectoCliente $proyecto)
    {
        if ($proyecto->movimientos()->exists()) {
            return back()->withErrors(['proyecto' => 'El proyecto tiene cobros registrados: finalizalo en lugar de eliminarlo.']);
        }
        $proyecto->delete();

        return redirect()->route('pampaflow.index')->with('ok', 'Proyecto eliminado.');
    }
}
