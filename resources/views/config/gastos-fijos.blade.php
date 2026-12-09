<x-layouts.app titulo="Gastos fijos">
    <x-page-header titulo="Gastos fijos" subtitulo="Plantilla mensual: genera automáticamente los vencimientos de cada mes">
        <a href="{{ route('vencimientos.index') }}" class="btn btn-light btn-sm">Ver vencimientos</a>
    </x-page-header>
    <div class="card mb-4 overflow-x-auto">
        <table class="tabla">
            <thead class="bg-slate-50"><tr><th>Día</th><th>Gasto</th><th>Unidad</th><th>Rubro</th><th>Cuenta</th><th class="num">Estimado</th><th></th></tr></thead>
            <tbody>
                @forelse ($gastos as $g)
                    <tr @class(['opacity-50' => ! $g->activo])>
                        <td class="font-semibold">{{ $g->dia_vencimiento }}</td>
                        <td>{{ $g->nombre }}</td>
                        <td><x-unidad-badge :unidad="$g->unidad" /></td>
                        <td class="text-xs">{{ $g->categoria?->nombre }}</td>
                        <td class="text-xs">{{ $g->cuenta?->nombre }}</td>
                        <td class="num">{{ money($g->monto_estimado, $g->moneda) }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('config.gastos-fijos.edit', $g) }}" class="link text-xs">Editar</a>
                            <form method="POST" action="{{ route('config.gastos-fijos.destroy', $g) }}" class="inline" data-confirm="¿Eliminar {{ $g->nombre }}?">@csrf @method('DELETE')<button class="ml-2 text-xs text-rose-600 hover:underline">Eliminar</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-slate-400">Sin gastos fijos.</td></tr>
                @endforelse
            </tbody>
            @if ($gastos->isNotEmpty())
                <tfoot><tr class="font-semibold"><td colspan="5" class="px-3 py-2">Total mensual estimado (ARS)</td><td class="num px-3 py-2">{{ money($gastos->where('activo', true)->where('moneda', \App\Enums\Moneda::ARS)->sum('monto_estimado')) }}</td><td></td></tr></tfoot>
            @endif
        </table>
    </div>
    <div class="card card-pad"><h2 class="mb-3 font-semibold">Nuevo gasto fijo</h2>@include('config._gasto-fijo-form', ['gasto' => null, 'action' => route('config.gastos-fijos.store'), 'method' => 'POST'])</div>
</x-layouts.app>
