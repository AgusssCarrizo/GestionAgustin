<?php

namespace App\Http\Controllers;

use App\Enums\Moneda;
use App\Http\Requests\ProyectoRequest;
use App\Http\Requests\SocioRequest;
use App\Http\Requests\TransferenciaSocioRequest;
use App\Models\Cuenta;
use App\Models\ProyectoCliente;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Services\Finanzas;
use App\Services\Ledger;
use Illuminate\Http\Request;

/** PampaFlow: cuenta corriente de socios y proyectos / clientes. */
class PampaFlowController extends Controller
{
    public function index(Request $request, Finanzas $f)
    {
        $pf = UnidadNegocio::porSlug(UnidadNegocio::PAMPAFLOW);
        abort_unless($pf, 404, 'No existe la unidad PampaFlow.');
        $cuentas = Cuenta::activas()->conSaldo()->where('unidad_id', $pf->id)->get();

        return view('pampaflow.index', [
            'pf' => $pf,
            'socios' => Socio::where('unidad_id', $pf->id)->orderByDesc('es_titular')->orderBy('nombre')->get(),
            'proyectos' => ProyectoCliente::where('unidad_id', $pf->id)->orderBy('estado')->orderBy('cliente')->get(),
            'cuentas' => $cuentas,
            'monedas' => Moneda::cases(),
        ]);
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
