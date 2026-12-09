<?php

namespace App\Http\Controllers;

use App\Enums\TipoMovimiento;
use App\Http\Requests\MovimientoRequest;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\UnidadNegocio;
use App\Services\Finanzas;
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MovimientoController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'periodo' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'unidad_id' => ['nullable', 'integer'],
            'cuenta_id' => ['nullable', 'integer'],
            'tipo' => ['nullable', Rule::in(TipoMovimiento::valores())],
            'categoria_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'grupo' => ['nullable', 'uuid'],
        ]);
        $periodo = isset($f['grupo']) ? null : Finanzas::periodoValido($f['periodo'] ?? null);

        $q = Movimiento::with(['unidad', 'cuenta', 'categoria', 'socio', 'deuda', 'proyecto'])
            ->when($periodo, fn ($q) => $q->delPeriodo($periodo))
            ->when($f['unidad_id'] ?? null, fn ($q, $v) => $q->where('unidad_id', $v))
            ->when($f['cuenta_id'] ?? null, fn ($q, $v) => $q->where('cuenta_id', $v))
            ->when($f['tipo'] ?? null, fn ($q, $v) => $q->where('tipo', $v))
            ->when($f['categoria_id'] ?? null, fn ($q, $v) => $q->where('categoria_id', $v))
            ->when($f['grupo'] ?? null, fn ($q, $v) => $q->where('grupo_id', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->whereRaw('LOWER(nota) LIKE ?', ['%'.mb_strtolower($v).'%']));

        $totales = (clone $q)->selectRaw(Finanzas::SQL_ARS.' as ars, SUM(monto_usd_eq) as usd')->first();

        return view('movimientos.index', [
            'movimientos' => $q->orderByDesc('fecha')->orderByDesc('id')->paginate(50)->withQueryString(),
            'filtros' => $f,
            'periodo' => $periodo ?? Finanzas::periodoActual(),
            'totales' => $totales,
            'unidades' => UnidadNegocio::activas()->get(),
            'cuentas' => Cuenta::activas()->get(),
            'categorias' => Categoria::with('unidad')->activas()->get(),
        ]);
    }

    public function edit(string $grupo, Ledger $ledger)
    {
        $movs = Movimiento::where('grupo_id', $grupo)->with(['unidad', 'cuenta', 'categoria'])->get();
        abort_if($movs->isEmpty(), 404);
        $simples = array_map(fn ($t) => $t->value, TipoMovimiento::simples());
        $principal = $movs->first(fn ($m) => in_array($m->tipo->value, $simples, true));

        return view('movimientos.edit', [
            'grupo' => $grupo,
            'movs' => $movs,
            'principal' => $principal,
            'editable' => $ledger->esEditable($grupo),
            'unidades' => UnidadNegocio::activas()->get(),
            'categorias' => Categoria::activas()->get(['id', 'unidad_id', 'nombre', 'tipo_movimiento']),
            'cuentas' => Cuenta::activas()->get(),
            'tipos' => TipoMovimiento::simples(),
        ]);
    }

    public function update(MovimientoRequest $request, string $grupo, Ledger $ledger)
    {
        $ledger->editarSimple($grupo, $request->validated());

        return redirect()->route('movimientos.index', ['grupo' => $grupo])->with('ok', 'Movimiento actualizado.');
    }

    public function destroy(Request $request, string $grupo, Ledger $ledger)
    {
        $ledger->anularGrupo($grupo);

        $volver = $request->input('volver');

        return ($volver && str_starts_with($volver, url('/')) ? redirect($volver) : redirect()->route('movimientos.index'))
            ->with('ok', 'Operación anulada: se eliminaron todas sus líneas y se revirtieron sus efectos.');
    }
}
