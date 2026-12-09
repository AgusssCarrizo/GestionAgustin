<?php

namespace App\Http\Controllers;

use App\Enums\TipoMovimiento as T;
use App\Http\Requests\MovimientoRequest;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Parametro;
use App\Models\UnidadNegocio;
use App\Services\Finanzas;
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bazar (Decobazar): tablero de la unidad. El día a día se maneja en su propio sistema;
 * acá se vuelcan ventas, compras de mercadería y gastos para verlo junto al resto.
 */
class BazarController extends Controller
{
    /** Tipos que se cargan desde la pantalla del Bazar. */
    private const TIPOS = [T::Ingreso, T::ReposicionStock, T::GastoVariable, T::GastoFijo];

    public function index(Request $request, Finanzas $f)
    {
        $bazar = $this->unidad();
        $periodo = Finanzas::periodoValido($request->query('periodo'));
        $tipo = T::tryFrom((string) $request->query('tipo'));

        $movimientos = Movimiento::with(['cuenta', 'categoria'])
            ->where('unidad_id', $bazar->id)
            ->delPeriodo($periodo)
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo->value))
            ->orderByDesc('fecha')->orderByDesc('id')
            ->get();

        $vencimientos = $f->vencimientos($periodo)->filter(fn ($p) => (int) $p->gastoFijo->unidad_id === $bazar->id)->values();

        return view('bazar.index', [
            'bazar' => $bazar,
            'periodo' => $periodo,
            'tipo' => $tipo,
            'r' => $f->estadoResultados($periodo)[$bazar->id] ?? null,
            'historia' => $this->historia($bazar->id, $periodo, 6),
            'cuentasBazar' => Cuenta::activas()->conSaldo()->where('unidad_id', $bazar->id)->get(),
            'cuentas' => Cuenta::activas()->conSaldo()->get(),
            'categorias' => Categoria::activas()->where('unidad_id', $bazar->id)->get(['id', 'unidad_id', 'nombre', 'tipo_movimiento']),
            'movimientos' => $movimientos,
            'vencimientos' => $vencimientos,
            'tipos' => self::TIPOS,
            'tc' => Parametro::tc(),
        ]);
    }

    public function storeMovimiento(MovimientoRequest $request, Ledger $ledger)
    {
        $d = $request->validated();
        abort_unless((int) $d['unidad_id'] === $this->unidad()->id, 422, 'El movimiento no es del Bazar.');
        $grupo = $ledger->simple($d);
        $tipo = T::from($d['tipo']);

        return redirect()->route('bazar.index', ['periodo' => substr($d['fecha'], 0, 7)])
            ->with('ok', $tipo->label().' del Bazar registrado: '.money($d['monto'], Cuenta::find($d['cuenta_id'])->moneda))
            ->with('grupo', $grupo)
            ->with('bazar_ultimo', ['tipo' => $d['tipo'], 'cuenta_id' => $d['cuenta_id'], 'categoria_id' => $d['categoria_id'] ?? null]);
    }

    private function unidad(): UnidadNegocio
    {
        $bazar = UnidadNegocio::porSlug(UnidadNegocio::BAZAR);
        abort_unless($bazar, 404, 'No existe la unidad Bazar.');

        return $bazar;
    }

    /** Totales ARS por tipo de los últimos $meses períodos (el más viejo primero). */
    private function historia(int $unidadId, string $periodo, int $meses): array
    {
        $filas = [];
        for ($i = $meses - 1; $i >= 0; $i--) {
            $p = periodo_mover($periodo, -$i);
            [$desde, $hasta] = Movimiento::rangoPeriodo($p);
            $tot = Movimiento::where('unidad_id', $unidadId)
                ->whereBetween('fecha', [$desde, $hasta])
                ->groupBy('tipo')
                ->select('tipo', DB::raw(Finanzas::SQL_ARS.' as total'))
                ->get()
                ->mapWithKeys(fn ($m) => [($m->tipo instanceof T ? $m->tipo->value : $m->tipo) => (float) $m->total]);
            $v = fn (T $t) => round($tot[$t->value] ?? 0, 2);
            $ventas = $v(T::Ingreso) + $v(T::Rendimiento);
            $stock = $v(T::ReposicionStock);
            $gastos = $v(T::GastoFijo) + $v(T::GastoVariable);
            $filas[] = [
                'periodo' => $p,
                'ventas' => $ventas,
                'stock' => $stock,
                'gastos' => $gastos,
                'resultado' => round($ventas + $stock + $gastos, 2),
                'subsidio' => $v(T::TransferenciaEntrada),
            ];
        }

        return $filas;
    }
}
