<?php

namespace App\Http\Controllers\Config;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioRequest;
use App\Models\UnidadNegocio;
use App\Models\User;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function index()
    {
        return view('config.usuarios', [
            'usuarios' => User::with('unidad')->orderBy('name')->get(),
            'unidades' => UnidadNegocio::activas()->get(),
            'roles' => RolUsuario::cases(),
        ]);
    }

    public function store(UsuarioRequest $request)
    {
        User::create($this->datos($request));

        return back()->with('ok', 'Usuario creado.');
    }

    public function edit(User $usuario)
    {
        return view('config.usuario-edit', ['usuario' => $usuario, 'unidades' => UnidadNegocio::activas()->get(), 'roles' => RolUsuario::cases()]);
    }

    public function update(UsuarioRequest $request, User $usuario)
    {
        $d = $this->datos($request);
        if ($usuario->is($request->user()) && $d['rol'] !== RolUsuario::Admin->value) {
            return back()->withErrors(['rol' => 'No podés quitarte el rol de administrador a vos mismo.']);
        }
        $usuario->update($d);

        return redirect()->route('config.usuarios.index')->with('ok', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $usuario)
    {
        if ($usuario->is($request->user())) {
            return back()->withErrors(['usuario' => 'No podés eliminar tu propio usuario.']);
        }
        $usuario->delete();

        return back()->with('ok', 'Usuario eliminado.');
    }

    private function datos(UsuarioRequest $request): array
    {
        $d = $request->validated();
        if (empty($d['password'])) {
            unset($d['password']);
        }
        unset($d['password_confirmation']);
        if ($d['rol'] === RolUsuario::Admin->value) {
            $d['unidad_id'] = null;
        }

        return $d;
    }
}
