<?php

namespace App\Http\Controllers\Config;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParametrosRequest;
use App\Models\Parametro;

class ParametroController extends Controller
{
    public function edit()
    {
        return view('config.parametros', ['p' => Parametro::pluck('valor', 'clave'), 'desc' => Parametro::pluck('descripcion', 'clave')]);
    }

    public function update(ParametrosRequest $request)
    {
        foreach ($request->validated() as $clave => $valor) {
            Parametro::fijar($clave, $valor);
        }

        return back()->with('ok', 'Parámetros guardados.');
    }
}
