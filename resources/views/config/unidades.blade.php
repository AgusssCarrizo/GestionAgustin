<x-layouts.app titulo="Unidades de negocio">
    <x-page-header titulo="Unidades de negocio" subtitulo="Empresa = su caja pertenece al negocio y nunca cuenta como excedente personal">
        <a href="{{ route('config.index') }}" class="btn btn-light btn-sm">← Configuración</a>
    </x-page-header>
    <div class="card mb-4 overflow-x-auto">
        <table class="tabla">
            <thead class="bg-slate-50"><tr><th>Unidad</th><th>Tipo</th><th class="num">Rubros</th><th class="num">Cuentas</th><th class="num">Movimientos</th><th></th></tr></thead>
            <tbody>
                @foreach ($unidades as $u)
                    <tr @class(['opacity-50' => ! $u->activa])>
                        <td><x-unidad-badge :unidad="$u" /> <span class="text-xs text-slate-400">{{ $u->slug }}</span></td>
                        <td class="text-xs">{{ $u->es_empresa ? 'Empresa' : 'Personal / soporte' }}</td>
                        <td class="num">{{ $u->categorias_count }}</td><td class="num">{{ $u->cuentas_count }}</td><td class="num">{{ $u->movimientos_count }}</td>
                        <td class="text-right"><a href="{{ route('config.unidades.edit', $u) }}" class="link text-xs">Editar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card card-pad"><h2 class="mb-3 font-semibold">Nueva unidad</h2>@include('config._unidad-form', ['unidad' => null, 'action' => route('config.unidades.store'), 'method' => 'POST'])</div>
</x-layouts.app>
