<?php

namespace App\Http\Controllers\Config;

use App\Http\Controllers\Controller;
use App\Http\Requests\UnidadRequest;
use App\Models\UnidadNegocio;

class UnidadController extends Controller
{
    public function index()
    {
        return view('config.unidades', [
            'unidades' => UnidadNegocio::withCount(['categorias', 'cuentas', 'movimientos'])->orderBy('orden')->get(),
        ]);
    }

    public function store(UnidadRequest $request)
    {
        UnidadNegocio::create($request->validated());

        return back()->with('ok', 'Unidad creada.');
    }

    public function edit(UnidadNegocio $unidad)
    {
        return view('config.unidad-edit', ['unidad' => $unidad]);
    }

    public function update(UnidadRequest $request, UnidadNegocio $unidad)
    {
        $unidad->update($request->validated());

        return redirect()->route('config.unidades.index')->with('ok', 'Unidad actualizada.');
    }
}
