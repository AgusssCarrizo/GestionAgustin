<?php

namespace App\Http\Controllers\Config;

use App\Enums\Moneda;
use App\Enums\RolCuenta;
use App\Http\Controllers\Controller;
use App\Http\Requests\CuentaRequest;
use App\Models\Cuenta;
use App\Models\UnidadNegocio;

class CuentaController extends Controller
{
    public function index()
    {
        return view('config.cuentas', [
            'cuentas' => Cuenta::with('unidad')->conSaldo()->orderBy('orden')->orderBy('nombre')->get(),
            'cuenta' => null,
        ] + $this->opciones());
    }

    public function store(CuentaRequest $request)
    {
        Cuenta::create($request->validated());

        return back()->with('ok', 'Cuenta creada.');
    }

    public function edit(Cuenta $cuenta)
    {
        return view('config.cuenta-edit', ['cuenta' => $cuenta] + $this->opciones());
    }

    public function update(CuentaRequest $request, Cuenta $cuenta)
    {
        $d = $request->validated();
        if ($cuenta->movimientos()->exists() && $d['moneda'] !== $cuenta->moneda->value) {
            return back()->withErrors(['moneda' => 'No se puede cambiar la moneda de una cuenta con movimientos.'])->withInput();
        }
        $cuenta->update($d);

        return redirect()->route('config.cuentas.index')->with('ok', 'Cuenta actualizada.');
    }

    public function destroy(Cuenta $cuenta)
    {
        if ($cuenta->movimientos()->exists()) {
            return back()->withErrors(['cuenta' => 'La cuenta tiene movimientos: desactivala en lugar de eliminarla.']);
        }
        $cuenta->delete();

        return back()->with('ok', 'Cuenta eliminada.');
    }

    private function opciones(): array
    {
        return ['unidades' => UnidadNegocio::activas()->get(), 'monedas' => Moneda::cases(), 'roles' => RolCuenta::cases()];
    }
}
