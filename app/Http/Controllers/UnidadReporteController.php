<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\ProyectoCliente;
use App\Models\Socio;
use App\Models\UnidadNegocio;
use App\Services\Finanzas;
use Illuminate\Http\Request;

/** Reporte por unidad. Es la única vista del rol lector_unidad (ej. compañero en PampaFlow). */
class UnidadReporteController extends Controller
{
    public function __invoke(Request $request, UnidadNegocio $unidad, Finanzas $f)
    {
        $user = $request->user();
        abort_unless($user->puedeVerUnidad($unidad->id), 403);
        $periodo = Finanzas::periodoValido($request->query('periodo'));
        $er = $f->estadoResultados($periodo, $user);

        return view('unidades.reporte', [
            'unidad' => $unidad,
            'periodo' => $periodo,
            'r' => $er[$unidad->id] ?? null,
            'cuentas' => Cuenta::activas()->conSaldo()->where('unidad_id', $unidad->id)->get(),
            'movimientos' => Movimiento::with(['cuenta', 'categoria', 'socio'])->where('unidad_id', $unidad->id)
                ->delPeriodo($periodo)->orderByDesc('fecha')->orderByDesc('id')->get(),
            'socios' => Socio::where('unidad_id', $unidad->id)->get(),
            'proyectos' => ProyectoCliente::where('unidad_id', $unidad->id)->orderBy('estado')->get(),
        ]);
    }
}
