<?php

namespace App\Http\Controllers\Config;

use App\Enums\Moneda;
use App\Http\Controllers\Controller;
use App\Http\Requests\GastoFijoRequest;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\GastoFijo;
use App\Models\UnidadNegocio;

class GastoFijoController extends Controller
{
    public function index()
    {
        return view('config.gastos-fijos', [
            'gastos' => GastoFijo::with(['unidad', 'categoria', 'cuenta'])->orderBy('dia_vencimiento')->get(),
        ] + $this->opciones());
    }

    public function store(GastoFijoRequest $request)
    {
        GastoFijo::create($request->validated());

        return back()->with('ok', 'Gasto fijo agregado. Aparece en Vencimientos desde el mes en curso.');
    }

    public function edit(GastoFijo $gastoFijo)
    {
        return view('config.gasto-fijo-edit', ['gasto' => $gastoFijo] + $this->opciones());
    }

    public function update(GastoFijoRequest $request, GastoFijo $gastoFijo)
    {
        $gastoFijo->update($request->validated());
        // Actualiza el estimado de los vencimientos aún pendientes.
        $gastoFijo->pagos()->where('estado', 'pendiente')->update(['monto_estimado' => $gastoFijo->monto_estimado]);

        return redirect()->route('config.gastos-fijos.index')->with('ok', 'Gasto fijo actualizado.');
    }

    public function destroy(GastoFijo $gastoFijo)
    {
        if ($gastoFijo->pagos()->where('estado', 'pagado')->exists()) {
            $gastoFijo->update(['activo' => false]);
            $gastoFijo->pagos()->where('estado', 'pendiente')->delete();

            return back()->with('ok', 'El gasto tenía pagos históricos: se desactivó y se quitaron sus vencimientos pendientes.');
        }
        $gastoFijo->delete();

        return back()->with('ok', 'Gasto fijo eliminado.');
    }

    private function opciones(): array
    {
        return [
            'unidades' => UnidadNegocio::activas()->get(),
            'categorias' => Categoria::activas()->where('tipo_movimiento', 'gasto_fijo')->get(['id', 'unidad_id', 'nombre', 'tipo_movimiento']),
            'cuentas' => Cuenta::activas()->get(),
            'monedas' => Moneda::cases(),
        ];
    }
}
