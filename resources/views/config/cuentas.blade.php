<x-layouts.app titulo="Cuentas">
    <x-page-header titulo="Cuentas / cajas" subtitulo="Saldo = saldo inicial + suma del libro mayor">
        <a href="{{ route('config.index') }}" class="btn btn-light btn-sm">← Configuración</a>
    </x-page-header>
    <div class="card mb-4 overflow-x-auto">
        <table class="tabla">
            <thead class="bg-slate-50"><tr><th>Cuenta</th><th>Unidad</th><th>Rol</th><th>Flags</th><th class="num">Saldo inicial</th><th class="num">Saldo actual</th><th></th></tr></thead>
            <tbody>
                @foreach ($cuentas as $c)
                    <tr @class(['opacity-50' => ! $c->activa])>
                        <td class="font-medium">{{ $c->nombre }} <span class="text-xs text-slate-400">{{ $c->moneda->value }}</span></td>
                        <td><x-unidad-badge :unidad="$c->unidad" /></td>
                        <td class="text-xs">{{ $c->rol->label() }}</td>
                        <td class="text-xs">@if($c->computa_excedente)<span class="badge bg-emerald-100 text-emerald-800">excedente</span>@endif @if($c->computa_meta)<span class="badge bg-indigo-100 text-indigo-800">meta</span>@endif</td>
                        <td class="num">{{ money($c->saldo_inicial, $c->moneda) }}</td>
                        <td class="num font-semibold">{{ money($c->saldo, $c->moneda) }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('config.cuentas.edit', $c) }}" class="link text-xs">Editar</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card card-pad">
        <h2 class="mb-3 font-semibold">Nueva cuenta</h2>
        @include('config._cuenta-form', ['action' => route('config.cuentas.store'), 'method' => 'POST'])
    </div>
</x-layouts.app>
