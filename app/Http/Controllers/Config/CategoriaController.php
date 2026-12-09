<?php

namespace App\Http\Controllers\Config;

use App\Enums\TipoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaRequest;
use App\Models\Categoria;
use App\Models\Movimiento;
use App\Models\UnidadNegocio;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
    public function index(Request $request)
    {
        $unidades = UnidadNegocio::activas()->get();

        return view('config.categorias', [
            'unidades' => $unidades,
            'categorias' => Categoria::with('unidad')
                ->when($request->query('unidad_id'), fn ($q, $u) => $q->where('unidad_id', $u))
                ->orderBy('unidad_id')->orderBy('tipo_movimiento')->orderBy('nombre')->get()
                ->groupBy('unidad_id'),
            'tipos' => TipoMovimiento::cases(),
            'unidadFiltro' => $request->query('unidad_id'),
        ]);
    }

    public function store(CategoriaRequest $request)
    {
        Categoria::create($request->validated());

        return back()->with('ok', 'Categoría creada.')->withInput($request->only('unidad_id', 'tipo_movimiento'));
    }

    public function edit(Categoria $categoria)
    {
        return view('config.categoria-edit', [
            'categoria' => $categoria,
            'unidades' => UnidadNegocio::activas()->get(),
            'tipos' => TipoMovimiento::cases(),
        ]);
    }

    public function update(CategoriaRequest $request, Categoria $categoria)
    {
        $categoria->update($request->validated());

        return redirect()->route('config.categorias.index')->with('ok', 'Categoría actualizada.');
    }

    public function destroy(Categoria $categoria)
    {
        if (Movimiento::where('categoria_id', $categoria->id)->exists()) {
            return back()->withErrors(['categoria' => 'La categoría tiene movimientos: desactivala en lugar de eliminarla.']);
        }
        $categoria->delete();

        return back()->with('ok', 'Categoría eliminada.');
    }
}
