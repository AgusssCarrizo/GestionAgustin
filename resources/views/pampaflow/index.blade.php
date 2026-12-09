<x-layouts.app titulo="PampaFlow">
    <x-page-header titulo="PampaFlow" subtitulo="Cuenta corriente de socios y proyectos / clientes">
        <a href="{{ route('unidades.reporte', $pf) }}" class="btn btn-light btn-sm">Estado de resultados</a>
        <a href="{{ route('carga.create', ['tab' => 'cobro']) }}" class="btn btn-primary btn-sm">Cobrar y repartir</a>
    </x-page-header>

    @php $pendiente = $socios->where('es_titular', false)->sum(fn ($s) => (float) $s->saldo_pendiente_pago); @endphp
    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        @foreach ($cuentas as $c)
            <div class="card card-pad"><p class="card-title">{{ $c->nombre }}</p><p class="text-xl font-bold">{{ money($c->saldo, $c->moneda, 0) }}</p><p class="text-xs text-slate-500">Fondo de la empresa (no es excedente personal)</p></div>
        @endforeach
        <div class="card card-pad"><p class="card-title">Pendiente a socios</p><p class="text-xl font-bold text-amber-700">{{ money($pendiente, 'ARS', 0) }}</p><p class="text-xs text-slate-500">Ya descontado de la caja de la empresa; queda físicamente en la cuenta hasta transferirlo.</p></div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card">
            <h2 class="p-4 pb-2 font-semibold">Socios</h2>
            <table class="tabla">
                <thead><tr><th>Socio</th><th class="num">% default</th><th class="num">Pendiente</th><th></th></tr></thead>
                <tbody>
                    @foreach ($socios as $s)
                        <tr>
                            <td>{{ $s->nombre }} @if($s->es_titular)<span class="badge bg-indigo-100 text-indigo-800">titular</span>@endif @unless($s->activo)<span class="badge bg-slate-200">inactivo</span>@endunless</td>
                            <td class="num">{{ num($s->porcentaje_default, 1) }}%</td>
                            <td class="num font-semibold {{ (float) $s->saldo_pendiente_pago > 0 ? 'text-amber-700' : 'text-slate-400' }}">{{ $s->es_titular ? '—' : money($s->saldo_pendiente_pago, $s->moneda, 0) }}</td>
                            <td class="text-right"><a href="{{ route('pampaflow.socios.edit', $s) }}" class="link text-xs">Editar</a></td>
                        </tr>
                        @if (! $s->es_titular && (float) $s->saldo_pendiente_pago > 0)
                            <tr><td colspan="4">
                                <form method="POST" action="{{ route('pampaflow.socios.transferencia', $s) }}" class="flex gap-2">
                                    @csrf
                                    <input name="monto" inputmode="decimal" class="input py-1.5" value="{{ num($s->saldo_pendiente_pago) }}">
                                    <button class="btn btn-success btn-sm whitespace-nowrap">Transferido</button>
                                </form>
                            </td></tr>
                        @endif
                    @endforeach
                    <tr class="bg-slate-50"><td class="text-xs text-slate-500">Fondo retenido en la empresa</td><td class="num text-xs">{{ num(100 - $socios->where('activo', true)->sum(fn ($s) => (float) $s->porcentaje_default), 1) }}%</td><td colspan="2"></td></tr>
                </tbody>
            </table>
            <details class="p-4">
                <summary class="cursor-pointer text-sm font-semibold">＋ Agregar socio</summary>
                @include('pampaflow._socio-form', ['socio' => null, 'action' => route('pampaflow.socios.store'), 'method' => 'POST'])
            </details>
        </section>

        <section class="card">
            <h2 class="p-4 pb-2 font-semibold">Proyectos / clientes</h2>
            <ul class="divide-y divide-slate-100">
                @forelse ($proyectos as $p)
                    <li class="px-4 py-3 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div><p class="font-semibold">{{ $p->proyecto }}</p><p class="text-xs text-slate-500">{{ $p->cliente }}</p></div>
                            <div class="text-right">
                                <span @class(['badge', 'bg-emerald-100 text-emerald-800' => $p->estado === 'activo', 'bg-slate-200 text-slate-600' => $p->estado !== 'activo'])>{{ $p->estado }}</span>
                                <a href="{{ route('pampaflow.proyectos.edit', $p) }}" class="link ml-2 text-xs">Editar</a>
                            </div>
                        </div>
                        <div class="mt-2 flex justify-between text-xs text-slate-500"><span>Cobrado {{ money($p->monto_cobrado, $p->moneda, 0) }} de {{ money($p->monto_total, $p->moneda, 0) }}</span><span>Resta {{ money($p->saldoPorCobrar(), $p->moneda, 0) }}</span></div>
                        <div class="progress mt-1"><div style="width: {{ $p->porcentajeCobrado() }}%"></div></div>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-slate-400">Sin proyectos.</li>
                @endforelse
            </ul>
            <details class="p-4" @if($errors->has('cliente') || $errors->has('proyecto')) open @endif>
                <summary class="cursor-pointer text-sm font-semibold">＋ Agregar proyecto</summary>
                @include('pampaflow._proyecto-form', ['proyecto' => null, 'action' => route('pampaflow.proyectos.store'), 'method' => 'POST'])
            </details>
        </section>
    </div>
</x-layouts.app>
